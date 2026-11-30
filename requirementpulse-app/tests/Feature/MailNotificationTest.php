<?php

namespace Tests\Feature;

use App\Mail\RequirementTestMail;
use App\Mail\RequirementUpdateMail;
use App\Models\RequirementNotification;
use App\Models\RequirementVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Support\MakesFixtures;
use Tests\TestCase;

class MailNotificationTest extends TestCase
{
    use DatabaseMigrations, MakesFixtures;

    public function test_requirement_publication_queues_one_email_per_affected_student(): void
    {
        Mail::fake();

        $instructor = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($instructor, 3);
        Sanctum::actingAs($instructor);

        $this->postJson('/api/requirements', $this->requirementPayload($section))
            ->assertCreated();

        $this->assertSame(3, RequirementNotification::count());
        Mail::assertQueued(RequirementUpdateMail::class, 3);
    }

    public function test_requirement_publication_defers_email_when_sync_queue_is_configured(): void
    {
        Mail::fake();
        config()->set('queue.default', 'sync');

        $instructor = $this->makeUser('instructor');
        [$section] = $this->makeSection($instructor, 1);
        Sanctum::actingAs($instructor);

        $this->postJson('/api/requirements', $this->requirementPayload($section))
            ->assertCreated();

        $mail = Mail::queued(RequirementUpdateMail::class)->first();
        $this->assertNotNull($mail);
        $this->assertSame('deferred', $mail->connection);
    }

    public function test_publication_reports_zero_recipients_when_section_students_are_inactive(): void
    {
        Mail::fake();

        $instructor = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($instructor, 1);
        $students->first()->update(['is_active' => false]);
        Sanctum::actingAs($instructor);

        $this->postJson('/api/requirements', $this->requirementPayload($section))
            ->assertCreated()
            ->assertJsonPath('affected_total', 0);

        $this->assertSame(0, RequirementNotification::count());
        Mail::assertNothingOutgoing();
    }

    public function test_duplicate_targets_still_queue_one_email_per_affected_student(): void
    {
        Mail::fake();

        $instructor = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($instructor, 3);
        $group = $this->makeGroup($section, $students->take(2));
        Sanctum::actingAs($instructor);

        $this->postJson('/api/requirements', $this->requirementPayload($section, [
            'targets' => [
                ['section_id' => $section->section_id],
                ['section_id' => $section->section_id, 'group_id' => $group->group_id],
            ],
        ]))
            ->assertCreated();

        Mail::assertQueued(RequirementUpdateMail::class, 3);
    }

    public function test_individual_student_target_queues_email_only_for_that_student(): void
    {
        Mail::fake();

        $instructor = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($instructor, 3);
        $selectedStudent = $students->first();
        Sanctum::actingAs($instructor);

        $this->postJson('/api/requirements', $this->requirementPayload($section, [
            'targets' => [[
                'section_id' => $section->section_id,
                'student_ids' => [$selectedStudent->id_number],
            ]],
        ]))->assertCreated()->assertJsonPath('affected_total', 1);

        Mail::assertQueued(RequirementUpdateMail::class, 1);
        Mail::assertQueued(RequirementUpdateMail::class, fn (RequirementUpdateMail $mail) => $mail->hasTo($selectedStudent->email));
        Mail::assertNotQueued(RequirementUpdateMail::class, fn (RequirementUpdateMail $mail) => $mail->hasTo($students->last()->email));
    }

    public function test_requirement_update_email_contains_version_and_change_details(): void
    {
        Mail::fake();

        $instructor = $this->makeUser('instructor');
        [$section] = $this->makeSection($instructor, 2);
        Sanctum::actingAs($instructor);

        $requirementId = $this->postJson('/api/requirements', $this->requirementPayload($section))
            ->assertCreated()
            ->json('requirement.requirement_id');

        $this->putJson("/api/requirements/{$requirementId}", [
            'instructions' => 'Submit a revised report.',
            'reason' => 'Clarified instructions',
            'targets' => [['section_id' => $section->section_id]],
        ])->assertCreated();

        Mail::assertQueued(RequirementUpdateMail::class, 4);
        Mail::assertQueued(RequirementUpdateMail::class, function (RequirementUpdateMail $mail) use ($requirementId) {
            return $mail->version->requirement_id === $requirementId
                && $mail->version->version_no === 2
                && $mail->version->change_reason === 'Clarified instructions'
                && collect($mail->changes)->contains(fn (array $change) => $change['field'] === 'Instructions'
                    && $change['previous'] === 'Write a 3-page case study.'
                    && $change['updated'] === 'Submit a revised report.');
        });
    }

    public function test_smtp_test_mailable_can_be_faked(): void
    {
        Mail::fake();

        Mail::to('recipient@example.test')->send(new RequirementTestMail);

        Mail::assertSent(RequirementTestMail::class, 1);
    }

    public function test_mail_test_command_rejects_log_mailer(): void
    {
        config()->set('mail.default', 'log');

        $exitCode = Artisan::call('mail:test', ['recipient' => 'recipient@example.test']);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('is not SMTP', Artisan::output());
    }

    public function test_mail_test_command_rejects_missing_smtp_configuration(): void
    {
        config()->set('mail.default', 'smtp');
        config()->set('mail.mailers.smtp.host', '');
        config()->set('mail.mailers.smtp.port', null);
        config()->set('mail.mailers.smtp.username', '');
        config()->set('mail.mailers.smtp.password', '');
        config()->set('mail.from.address', '');

        $exitCode = Artisan::call('mail:test', ['recipient' => 'recipient@example.test']);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Missing or invalid', Artisan::output());
        $this->assertStringNotContainsString('SMTP test email sent successfully', Artisan::output());
    }

    public function test_mail_test_command_validates_recipient(): void
    {
        $exitCode = Artisan::call('mail:test', ['recipient' => 'not-an-email']);

        $this->assertSame(2, $exitCode);
        $this->assertStringContainsString('recipient address is invalid', Artisan::output());
    }

    public function test_mail_test_command_reports_success_when_smtp_sends(): void
    {
        Mail::fake();
        config()->set('mail.default', 'smtp');
        config()->set('mail.mailers.smtp.host', 'smtp.gmail.com');
        config()->set('mail.mailers.smtp.port', 465);
        config()->set('mail.mailers.smtp.username', 'sender@example.test');
        config()->set('mail.mailers.smtp.password', 'configured-secret');
        config()->set('mail.from.address', 'sender@example.test');

        $exitCode = Artisan::call('mail:test', ['recipient' => 'recipient@example.test']);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('transport accepted', Artisan::output());
        Mail::assertSent(RequirementTestMail::class, 1);
    }

    public function test_mail_test_command_rejects_array_mailer(): void
    {
        config()->set('mail.default', 'array');

        $exitCode = Artisan::call('mail:test', ['recipient' => 'recipient@example.test']);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('is not SMTP', Artisan::output());
    }

    public function test_missing_and_invalid_recipient_addresses_are_skipped(): void
    {
        Mail::fake();

        $instructor = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($instructor, 3);
        $students->first()->update(['email' => '']);
        $students->last()->update(['email' => 'not-an-email']);
        Sanctum::actingAs($instructor);

        $this->postJson('/api/requirements', $this->requirementPayload($section))->assertCreated();

        Mail::assertQueued(RequirementUpdateMail::class, 1);
        $this->assertSame(3, RequirementNotification::count());
    }

    public function test_each_distinct_affected_email_is_queued_once(): void
    {
        Mail::fake();

        $instructor = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($instructor, 3);
        Sanctum::actingAs($instructor);

        $this->postJson('/api/requirements', $this->requirementPayload($section))->assertCreated();

        $queue = Mail::queued(RequirementUpdateMail::class);
        $addresses = $queue
            ->flatMap(fn (RequirementUpdateMail $mail) => $mail->to)
            ->pluck('address')
            ->unique()
            ->values();

        $this->assertCount(3, $addresses);
        Mail::assertQueued(RequirementUpdateMail::class, 3);
        $this->assertSame(3, RequirementNotification::count());
    }

    public function test_unaffected_student_does_not_receive_email(): void
    {
        Mail::fake();

        $instructor = $this->makeUser('instructor');
        [$section, $students] = $this->makeSection($instructor, 2);
        $unaffected = $this->makeUser();
        Sanctum::actingAs($instructor);

        $this->postJson('/api/requirements', $this->requirementPayload($section))->assertCreated();

        Mail::assertQueued(RequirementUpdateMail::class, 2);
        Mail::assertNotQueued(RequirementUpdateMail::class, function (RequirementUpdateMail $mail) use ($unaffected) {
            return $mail->hasTo($unaffected->email);
        });
    }

    public function test_initial_administrator_seeding_does_not_overwrite_existing_admin(): void
    {
        $admin = $this->makeUser(User::ADMIN, [
            'id_number' => 'KEEP-ME',
            'full_name' => 'Existing Admin',
        ]);

        config()->set('app.initial_admin_password', 'A-very-secure-setup-password');
        config()->set('app.initial_admin_email', 'new-admin@example.test');
        $this->artisan('db:seed')->assertSuccessful();

        $this->assertSame('Existing Admin', $admin->fresh()->full_name);
        $this->assertSame(1, User::where('role', User::ADMIN)->count());
    }

    public function test_requirement_update_mailable_renders_change_comparison_and_safe_application_link(): void
    {
        $instructor = $this->makeUser('instructor');
        [$section] = $this->makeSection($instructor, 1);
        Sanctum::actingAs($instructor);
        $requirementId = $this->postJson('/api/requirements', $this->requirementPayload($section))
            ->assertCreated()
            ->json('requirement.requirement_id');

        $this->putJson("/api/requirements/{$requirementId}", [
            'instructions' => 'Submit a revised report.',
            'reason' => 'Clarified instructions',
            'targets' => [['section_id' => $section->section_id]],
        ])->assertCreated();

        $version = RequirementVersion::where('requirement_id', $requirementId)
            ->where('version_no', 2)
            ->firstOrFail();
        config()->set('app.url', 'https://portal.example.test');

        $mail = new RequirementUpdateMail($version, ["Section: {$section->section_code}"]);
        $html = $mail->render();

        $this->assertStringContainsString('Actual changes', $html);
        $this->assertStringContainsString('Write a 3-page case study.', $html);
        $this->assertStringContainsString('Submit a revised report.', $html);
        $this->assertStringContainsString($version->created_at->format('F j, Y at g:i A'), $html);
        $this->assertStringContainsString("https://portal.example.test/#/requirements/{$requirementId}", $html);
    }

    public function test_email_is_not_queued_when_requirement_transaction_rolls_back(): void
    {
        Mail::fake();
        $instructor = $this->makeUser('instructor');
        [$section] = $this->makeSection($instructor, 1);

        DB::beginTransaction();
        Sanctum::actingAs($instructor);
        $this->postJson('/api/requirements', $this->requirementPayload($section))->assertCreated();
        DB::rollBack();

        Mail::assertNothingQueued();
    }
}
