<?php

namespace Tests\Feature;

use App\Mail\RequirementTestMail;
use App\Mail\RequirementUpdateMail;
use App\Models\RequirementNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Support\MakesFixtures;
use Tests\TestCase;

class MailNotificationTest extends TestCase
{
    use RefreshDatabase, MakesFixtures;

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
                && $mail->version->change_reason === 'Clarified instructions';
        });
    }

    public function test_smtp_test_mailable_can_be_faked(): void
    {
        Mail::fake();

        Mail::to('recipient@example.test')->send(new RequirementTestMail());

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
        $this->assertStringContainsString('SMTP test email sent successfully', Artisan::output());
        Mail::assertSent(RequirementTestMail::class, 1);
    }
}
