<?php

namespace Tests\Feature;

use App\Models\Acknowledgment;
use App\Models\AffectedTarget;
use App\Models\AffectedUser;
use App\Models\Requirement;
use App\Models\RequirementNotification;
use App\Models\RequirementVersion;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Tests\Support\MakesFixtures;
use Tests\TestCase;

class RequirementPulseTest extends TestCase
{
    use MakesFixtures, RefreshDatabase;

    // ---------- Algorithm A: authentication ----------

    public function test_login_succeeds_and_rejects_bad_password(): void
    {
        $u = $this->makeUser('instructor', ['id_number' => 'I1', 'password_hash' => 'secret123']);

        $this->postJson('/api/login', ['id_number' => 'I1', 'password' => 'secret123'])
            ->assertOk()->assertJsonPath('user.role', 'instructor')->assertJsonStructure(['token']);
        $this->postJson('/api/login', ['id_number' => 'I1', 'password' => 'wrong'])->assertStatus(401);
    }

    public function test_every_role_can_change_its_own_password(): void
    {
        foreach (User::ROLES as $role) {
            $user = $this->makeUser($role);
            Sanctum::actingAs($user);

            $this->patchJson('/api/me/password', [
                'current_password' => 'secret123',
                'new_password' => 'updated-secret',
                'new_password_confirmation' => 'updated-secret',
            ])->assertOk()->assertJsonPath('message', 'Password changed successfully. Please sign in again.');

            $this->assertTrue(Hash::check('updated-secret', $user->fresh()->password_hash));
        }
    }

    public function test_password_change_checks_the_current_password_and_confirmation(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->patchJson('/api/me/password', [
            'current_password' => 'incorrect',
            'new_password' => 'updated-secret',
            'new_password_confirmation' => 'updated-secret',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->patchJson('/api/me/password', [
            'current_password' => 'secret123',
            'new_password' => 'updated-secret',
            'new_password_confirmation' => 'not-the-same',
        ])->assertUnprocessable()->assertJsonValidationErrors('new_password');

        $this->assertTrue(Hash::check('secret123', $user->fresh()->password_hash));
    }

    public function test_password_change_revokes_existing_tokens_and_accepts_the_new_password(): void
    {
        $user = $this->makeUser();
        $currentToken = $user->createToken('current-session')->plainTextToken;
        $otherToken = $user->createToken('other-session')->plainTextToken;

        $this->withToken($currentToken)->patchJson('/api/me/password', [
            'current_password' => 'secret123',
            'new_password' => 'updated-secret',
            'new_password_confirmation' => 'updated-secret',
        ])->assertOk();

        Auth::forgetGuards();
        $this->withToken($currentToken)->getJson('/api/me')->assertUnauthorized();
        Auth::forgetGuards();
        $this->withToken($otherToken)->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/login', ['id_number' => $user->id_number, 'password' => 'secret123'])->assertUnauthorized();
        $this->postJson('/api/login', ['id_number' => $user->id_number, 'password' => 'updated-secret'])->assertOk();
    }

    public function test_disabled_account_cannot_log_in_or_use_existing_access(): void
    {
        $this->makeUser('student', ['id_number' => 'S1', 'is_active' => false]);
        $this->postJson('/api/login', ['id_number' => 'S1', 'password' => 'secret123'])->assertStatus(403);

        $disabled = $this->makeUser('student', ['is_active' => false]);
        Sanctum::actingAs($disabled);
        $this->getJson('/api/requirements')->assertStatus(403);
    }

    public function test_admin_created_accounts_receive_unique_year_prefixed_ids(): void
    {
        $yearPrefix = now()->format('y');
        $this->makeUser('student', ['id_number' => "$yearPrefix-00425"]);
        $admin = $this->makeUser('administrator');
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/users/next-id-number')
            ->assertOk()->assertJsonPath('id_number', "$yearPrefix-00426");

        $firstId = $this->postJson('/api/admin/users', [
            'id_number' => 'caller-supplied-value',
            'full_name' => 'First Created Account',
            'email' => 'first-created@test.local',
            'password' => 'temporary-secret',
            'role' => 'student',
        ])->assertCreated()->json('id_number');
        $secondId = $this->postJson('/api/admin/users', [
            'full_name' => 'Second Created Account',
            'email' => 'second-created@test.local',
            'password' => 'temporary-secret',
            'role' => 'instructor',
        ])->assertCreated()->json('id_number');

        $this->assertSame("$yearPrefix-00426", $firstId);
        $this->assertSame("$yearPrefix-00427", $secondId);
        $this->assertSame(1, User::where('id_number', $firstId)->count());
    }

    public function test_only_administrators_can_access_user_management_api(): void
    {
        foreach (User::ROLES as $role) {
            $user = $this->makeUser($role);
            Sanctum::actingAs($user);

            $response = $this->getJson('/api/admin/users');
            if ($role === User::ADMIN) {
                $response->assertOk();
            } else {
                $response->assertForbidden();
            }
        }
    }

    public function test_students_can_be_added_to_sections_and_groups_by_institution_id(): void
    {
        $admin = $this->makeUser(User::ADMIN);
        $instructor = $this->makeUser(User::INSTRUCTOR);
        $student = $this->makeUser(User::STUDENT, ['id_number' => '24-00426']);
        $legacyStudent = $this->makeUser(User::STUDENT);
        $section = Section::create([
            'instructor_id' => $instructor->user_id,
            'section_code' => 'S'.uniqid(),
            'subject_title' => 'Test Subject',
            'term' => 'T1',
        ]);
        $group = $this->makeGroup($section, collect());
        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/sections/{$section->section_id}/members", [
            'student_ids' => ['24-00426', $legacyStudent->user_id],
        ])->assertOk();

        $this->assertDatabaseHas('section_members', [
            'section_id' => $section->section_id,
            'student_id' => $student->user_id,
        ]);
        $this->assertDatabaseHas('section_members', [
            'section_id' => $section->section_id,
            'student_id' => $legacyStudent->user_id,
        ]);

        $this->postJson("/api/admin/sections/{$section->section_id}/groups/{$group->group_id}/members", [
            'student_ids' => ['24-00426'],
        ])->assertOk();

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->group_id,
            'student_id' => $student->user_id,
        ]);
    }

    public function test_adding_a_nonexistent_student_identifier_returns_validation_error(): void
    {
        $admin = $this->makeUser(User::ADMIN);
        $instructor = $this->makeUser(User::INSTRUCTOR);
        $section = Section::create([
            'instructor_id' => $instructor->user_id,
            'section_code' => 'S'.uniqid(),
            'subject_title' => 'Test Subject',
            'term' => 'T1',
        ]);
        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/sections/{$section->section_id}/members", [
            'student_ids' => ['24-99999'],
        ])->assertUnprocessable()->assertJsonValidationErrors('student_ids.0');
    }

    // ---------- Algorithms B + C: creation and versioning ----------

    public function test_creating_a_requirement_saves_v1_and_notifies_the_whole_section(): void
    {
        $inst = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($inst, 4);
        Sanctum::actingAs($inst);

        $this->postJson('/api/requirements', $this->requirementPayload($section))
            ->assertCreated()->assertJsonPath('version.version_no', 1)->assertJsonPath('affected_total', 4);

        $this->assertSame(4, RequirementNotification::count());
    }

    public function test_editing_creates_v2_and_keeps_v1_untouched(): void
    {
        $inst = $this->makeUser('instructor');
        [$section] = $this->makeSection($inst);
        Sanctum::actingAs($inst);
        $id = $this->postJson('/api/requirements', $this->requirementPayload($section))->json('requirement.requirement_id');

        $this->putJson("/api/requirements/$id", [
            'deadline' => '2026-12-18 17:00:00', 'reason' => 'Class suspension',
            'targets' => [['section_id' => $section->section_id]],
        ])->assertCreated()->assertJsonPath('version.version_no', 2)
            ->assertJsonPath('version.changes.0.field_name', 'deadline');

        $v1 = RequirementVersion::where('requirement_id', $id)->where('version_no', 1)->first();
        $this->assertSame('2026-12-15 17:00:00', $v1->deadline->format('Y-m-d H:i:s'));

        $this->getJson("/api/requirements/$id/compare?from=1&to=2")
            ->assertOk()->assertJsonCount(1, 'changes')->assertJsonPath('changes.0.field', 'deadline');
    }

    public function test_edit_requires_a_reason_and_a_real_change(): void
    {
        $inst = $this->makeUser('instructor');
        [$section] = $this->makeSection($inst);
        Sanctum::actingAs($inst);
        $id = $this->postJson('/api/requirements', $this->requirementPayload($section))->json('requirement.requirement_id');
        $targets = [['section_id' => $section->section_id]];

        $this->putJson("/api/requirements/$id", ['deadline' => '2026-12-18 17:00:00', 'targets' => $targets])
            ->assertStatus(422)->assertJsonValidationErrors('reason');

        // Same deadline, different formatting => still "no change".
        $this->putJson("/api/requirements/$id", ['deadline' => '2026-12-15T17:00:00', 'reason' => 'x', 'targets' => $targets])
            ->assertStatus(422)->assertJsonValidationErrors('changes');
        $this->assertSame(1, RequirementVersion::where('requirement_id', $id)->count());
    }

    public function test_version_rows_are_immutable(): void
    {
        $inst = $this->makeUser('instructor');
        [$section] = $this->makeSection($inst);
        Sanctum::actingAs($inst);
        $id = $this->postJson('/api/requirements', $this->requirementPayload($section))->json('requirement.requirement_id');
        $v = RequirementVersion::where('requirement_id', $id)->first();

        $this->expectException(LogicException::class);
        $v->update(['instructions' => 'tampered']);
    }

    public function test_only_the_owning_instructor_can_modify(): void
    {
        $owner = $this->makeUser('instructor');
        $other = $this->makeUser('instructor');
        [$section] = $this->makeSection($owner);
        Sanctum::actingAs($owner);
        $id = $this->postJson('/api/requirements', $this->requirementPayload($section))->json('requirement.requirement_id');

        Sanctum::actingAs($other);
        $this->putJson("/api/requirements/$id", [
            'deadline' => '2026-12-20 17:00:00', 'reason' => 'x', 'targets' => [['section_id' => $section->section_id]],
        ])->assertStatus(403);
    }

    public function test_students_cannot_create_requirements(): void
    {
        $inst = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($inst);
        Sanctum::actingAs($students->first());

        $this->postJson('/api/requirements', $this->requirementPayload($section))->assertStatus(403);
    }

    // ---------- Algorithm E + F: targeting and notification ----------

    public function test_group_only_change_notifies_only_that_group(): void
    {
        $inst = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($inst, 6);
        $group = $this->makeGroup($section, $students->take(2));
        Sanctum::actingAs($inst);
        $id = $this->postJson('/api/requirements', $this->requirementPayload($section))->json('requirement.requirement_id');

        $this->putJson("/api/requirements/$id", [
            'instructions' => 'New topic for this group.', 'reason' => 'Revised topic',
            'targets' => [['section_id' => $section->section_id, 'group_id' => $group->group_id]],
        ])->assertCreated()->assertJsonPath('affected_total', 2);

        // 6 from v1 + 2 from v2
        $this->assertSame(8, RequirementNotification::count());
    }

    public function test_student_in_both_section_and_group_is_counted_once(): void
    {
        $inst = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($inst, 4);
        $group = $this->makeGroup($section, $students->take(2));
        Sanctum::actingAs($inst);

        $this->postJson('/api/affected-preview', [
            'section_id' => $section->section_id,
            'targets' => [
                ['section_id' => $section->section_id],
                ['section_id' => $section->section_id, 'group_id' => $group->group_id],
            ],
        ])->assertOk()->assertJsonPath('total', 4);
    }

    public function test_cannot_target_a_section_you_do_not_teach(): void
    {
        $inst = $this->makeUser('instructor');
        [$mine] = $this->makeSection($inst);
        [$theirs] = $this->makeSection($this->makeUser('instructor'));
        Sanctum::actingAs($inst);

        $this->postJson('/api/affected-preview', [
            'section_id' => $mine->section_id,
            'targets' => [['section_id' => $theirs->section_id]],
        ])
            ->assertStatus(422);
    }

    public function test_cannot_target_another_section_you_teach(): void
    {
        $inst = $this->makeUser('instructor');
        [$sectionA] = $this->makeSection($inst);
        [$sectionB] = $this->makeSection($inst);
        Sanctum::actingAs($inst);

        $this->postJson('/api/requirements', $this->requirementPayload($sectionA, [
            'targets' => [['section_id' => $sectionB->section_id]],
        ]))->assertStatus(422);

        $this->assertSame(0, Requirement::count());
        $this->assertSame(0, RequirementNotification::count());
    }

    public function test_duplicate_targets_are_stored_once(): void
    {
        $inst = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($inst, 4);
        $group = $this->makeGroup($section, $students->take(2));
        Sanctum::actingAs($inst);

        $this->postJson('/api/requirements', $this->requirementPayload($section, [
            'targets' => [
                ['section_id' => $section->section_id, 'group_id' => $group->group_id],
                ['section_id' => $section->section_id, 'group_id' => $group->group_id],
            ],
        ]))->assertCreated()->assertJsonPath('affected_total', 2);

        $this->assertSame(1, AffectedTarget::count());
    }

    public function test_individual_student_target_only_resolves_an_active_section_member(): void
    {
        $instructor = $this->makeUser(User::INSTRUCTOR);
        [$section, $students] = $this->makeSection($instructor, 3);
        $selectedStudent = $students->first();
        $inactiveStudent = $this->makeUser(User::STUDENT, ['is_active' => false]);
        $section->students()->attach($inactiveStudent->user_id);
        Sanctum::actingAs($instructor);
        $target = ['section_id' => $section->section_id, 'student_ids' => [strtolower($selectedStudent->id_number)]];

        $this->postJson('/api/affected-preview', [
            'section_id' => $section->section_id,
            'targets' => [[
                'section_id' => $section->section_id,
                'student_ids' => [$inactiveStudent->id_number],
            ]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('targets.0.student_ids');

        $this->postJson('/api/affected-preview', [
            'section_id' => $section->section_id,
            'targets' => [$target],
        ])->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('students.0.user_id', $selectedStudent->user_id)
            ->assertJsonMissingPath('students.0.email');

        $requirementId = $this->postJson('/api/requirements', $this->requirementPayload($section, [
            'targets' => [$target],
        ]))->assertCreated()
            ->assertJsonPath('affected_total', 1)
            ->json('requirement.requirement_id');

        $version = RequirementVersion::where('requirement_id', $requirementId)->firstOrFail();
        $this->assertDatabaseHas('affected_targets', [
            'version_id' => $version->version_id,
            'section_id' => $section->section_id,
            'group_id' => null,
            'student_id' => $selectedStudent->user_id,
        ]);
        $this->assertDatabaseCount('affected_users', 1);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_individual_target_rejects_a_student_from_another_section(): void
    {
        $instructor = $this->makeUser(User::INSTRUCTOR);
        [$section] = $this->makeSection($instructor, 1);
        [, $otherStudents] = $this->makeSection($this->makeUser(User::INSTRUCTOR), 1);
        Sanctum::actingAs($instructor);

        $this->postJson('/api/requirements', $this->requirementPayload($section, [
            'targets' => [[
                'section_id' => $section->section_id,
                'student_ids' => [$otherStudents->first()->id_number],
            ]],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('targets.0.student_ids');

        $this->assertSame(0, Requirement::count());
        $this->assertSame(0, AffectedUser::count());
    }

    public function test_compare_rejects_invalid_versions(): void
    {
        $inst = $this->makeUser('instructor');
        [$section] = $this->makeSection($inst);
        Sanctum::actingAs($inst);
        $id = $this->postJson('/api/requirements', $this->requirementPayload($section))->json('requirement.requirement_id');

        $this->getJson("/api/requirements/$id/compare?from=abc")->assertStatus(422);
        $this->getJson("/api/requirements/$id/compare?from=1&to=99")->assertNotFound();
    }

    // ---------- Algorithm G: acknowledgment + visibility ----------

    public function test_acknowledging_twice_records_one_acknowledgment(): void
    {
        $inst = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($inst, 2);
        Sanctum::actingAs($inst);
        $this->postJson('/api/requirements', $this->requirementPayload($section))->assertCreated();

        $student = $students->first();
        Sanctum::actingAs($student);
        $nid = $this->getJson('/api/notifications')->json('0.notification_id');

        $this->postJson("/api/notifications/$nid/acknowledge")->assertOk()->assertJsonPath('status', 'acknowledged');
        $this->postJson("/api/notifications/$nid/acknowledge")->assertOk()->assertJsonPath('status', 'already_acknowledged');
        $this->assertSame(1, Acknowledgment::count());
    }

    public function test_acknowledging_an_older_version_does_not_acknowledge_a_newer_version(): void
    {
        $instructor = $this->makeUser(User::INSTRUCTOR);
        [$section, $students] = $this->makeSection($instructor, 1);
        Sanctum::actingAs($instructor);
        $requirementId = $this->postJson('/api/requirements', $this->requirementPayload($section))
            ->assertCreated()
            ->json('requirement.requirement_id');

        $student = $students->first();
        Sanctum::actingAs($student);
        $versionOneNoticeId = $this->getJson('/api/notifications')
            ->assertOk()
            ->json('0.notification_id');
        $this->postJson("/api/notifications/{$versionOneNoticeId}/acknowledge")
            ->assertOk()
            ->assertJsonPath('status', 'acknowledged');

        Sanctum::actingAs($instructor);
        $this->putJson("/api/requirements/{$requirementId}", [
            'instructions' => 'Submit the revised report.',
            'reason' => 'Updated instructions',
            'targets' => [['section_id' => $section->section_id]],
        ])->assertCreated()->assertJsonPath('version.version_no', 2);

        Sanctum::actingAs($student);
        $this->getJson('/api/requirements')
            ->assertOk()
            ->assertJsonPath('0.current_version.version_no', 2)
            ->assertJsonPath('0.my_status', 'needs_acknowledgment');
        $this->assertSame(1, Acknowledgment::count());
    }

    public function test_opening_notifications_returns_the_exact_version_and_comparison(): void
    {
        $instructor = $this->makeUser(User::INSTRUCTOR);
        [$section, $students] = $this->makeSection($instructor, 1);
        Sanctum::actingAs($instructor);
        $requirementId = $this->postJson('/api/requirements', $this->requirementPayload($section))
            ->assertCreated()
            ->json('requirement.requirement_id');
        $this->putJson("/api/requirements/{$requirementId}", [
            'instructions' => 'Submit the revised report.',
            'reason' => 'Updated instructions',
            'targets' => [['section_id' => $section->section_id]],
        ])->assertCreated();

        Sanctum::actingAs($students->first());
        $notifications = collect($this->getJson('/api/notifications')->assertOk()->json());
        $versionOne = $notifications->firstWhere('version_no', 1);
        $versionTwo = $notifications->firstWhere('version_no', 2);

        $this->postJson("/api/notifications/{$versionOne['notification_id']}/open")
            ->assertOk()
            ->assertJsonPath('version.version_no', 1)
            ->assertJsonPath('comparison', null);
        $this->postJson("/api/notifications/{$versionTwo['notification_id']}/open")
            ->assertOk()
            ->assertJsonPath('version.version_no', 2)
            ->assertJsonPath('comparison.changes.0.from', 'Write a 3-page case study.')
            ->assertJsonPath('comparison.changes.0.to', 'Submit the revised report.');
    }

    public function test_student_cannot_acknowledge_someone_elses_notice(): void
    {
        $inst = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($inst, 2);
        Sanctum::actingAs($inst);
        $this->postJson('/api/requirements', $this->requirementPayload($section))->assertCreated();

        $notice = RequirementNotification::whereHas('affectedUser', fn ($a) => $a->where('student_id', $students[0]->user_id))->first();
        Sanctum::actingAs($students[1]);

        $this->postJson("/api/notifications/{$notice->notification_id}/acknowledge")->assertStatus(403);
        $this->assertSame(0, Acknowledgment::count());
    }

    public function test_monitoring_shows_acknowledged_and_pending(): void
    {
        $inst = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($inst, 3);
        Sanctum::actingAs($inst);
        $id = $this->postJson('/api/requirements', $this->requirementPayload($section))->json('requirement.requirement_id');

        Sanctum::actingAs($students->first());
        $nid = $this->getJson('/api/notifications')->json('0.notification_id');
        $this->postJson("/api/notifications/$nid/acknowledge")->assertOk();

        Sanctum::actingAs($inst);
        $this->getJson("/api/requirements/$id/versions/1/acknowledgments")
            ->assertOk()->assertJsonPath('total', 3)->assertJsonPath('acknowledged', 1)->assertJsonPath('pending', 2);
        $this->getJson("/api/requirements/$id/versions/1/acknowledgments?status=pending")
            ->assertOk()->assertJsonCount(2, 'students');
    }

    public function test_students_only_see_requirements_for_their_own_section(): void
    {
        $inst = $this->makeUser('instructor');
        [$a] = $this->makeSection($inst);
        [$b, $bStudents] = $this->makeSection($inst);
        Sanctum::actingAs($inst);
        $idA = $this->postJson('/api/requirements', $this->requirementPayload($a))->json('requirement.requirement_id');

        Sanctum::actingAs($bStudents->first());
        $this->getJson("/api/requirements/$idA")->assertStatus(403);
        $this->getJson('/api/requirements')->assertOk()->assertJsonCount(0);
    }

    public function test_student_sees_needs_acknowledgment_status(): void
    {
        $inst = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($inst, 2);
        Sanctum::actingAs($inst);
        $this->postJson('/api/requirements', $this->requirementPayload($section))->assertCreated();

        Sanctum::actingAs($students->first());
        $this->getJson('/api/requirements')->assertOk()->assertJsonPath('0.my_status', 'needs_acknowledgment');
    }

    public function test_class_rep_sees_only_own_section_and_cannot_edit(): void
    {
        $inst = $this->makeUser('instructor');
        [$section] = $this->makeSection($inst, 2);
        $rep = $this->makeUser('class_representative');
        $section->students()->attach($rep->user_id);
        Sanctum::actingAs($inst);
        $id = $this->postJson('/api/requirements', $this->requirementPayload($section))->json('requirement.requirement_id');

        Sanctum::actingAs($rep);
        $this->getJson("/api/requirements/$id/versions/1/acknowledgments")->assertOk()->assertJsonPath('total', 3);
        $this->postJson('/api/requirements', $this->requirementPayload($section))->assertStatus(403);

        $this->getJson("/api/requirements/$id/versions/1/acknowledgments")
            ->assertOk()
            ->assertJsonMissingPath('students.0.user_id')
            ->assertJsonMissingPath('students.0.id_number');
    }
}
