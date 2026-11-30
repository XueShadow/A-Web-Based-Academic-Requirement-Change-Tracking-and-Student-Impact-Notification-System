<?php

namespace Tests\Feature;

use App\Models\Acknowledgment;
use App\Models\AffectedTarget;
use App\Models\Requirement;
use App\Models\RequirementNotification;
use App\Models\RequirementVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Tests\Support\MakesFixtures;
use Tests\TestCase;

class RequirementPulseTest extends TestCase
{
    use RefreshDatabase, MakesFixtures;

    // ---------- Algorithm A: authentication ----------

    public function test_login_succeeds_and_rejects_bad_password(): void
    {
        $u = $this->makeUser('instructor', ['id_number' => 'I1', 'password_hash' => 'secret123']);

        $this->postJson('/api/login', ['id_number' => 'I1', 'password' => 'secret123'])
            ->assertOk()->assertJsonPath('user.role', 'instructor')->assertJsonStructure(['token']);
        $this->postJson('/api/login', ['id_number' => 'I1', 'password' => 'wrong'])->assertStatus(401);
    }

    public function test_disabled_account_cannot_log_in_or_use_existing_access(): void
    {
        $this->makeUser('student', ['id_number' => 'S1', 'is_active' => false]);
        $this->postJson('/api/login', ['id_number' => 'S1', 'password' => 'secret123'])->assertStatus(403);

        $disabled = $this->makeUser('student', ['is_active' => false]);
        Sanctum::actingAs($disabled);
        $this->getJson('/api/requirements')->assertStatus(403);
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
    }
}
