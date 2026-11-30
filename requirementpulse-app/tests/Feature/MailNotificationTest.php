<?php

namespace Tests\Feature;

use App\Mail\RequirementTestMail;
use App\Mail\RequirementUpdateMail;
use App\Models\RequirementNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
