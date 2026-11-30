<?php

namespace App\Mail;

use App\Models\RequirementVersion;
use App\Support\Fields;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RequirementUpdateMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public array $targetLabels;

    public array $snapshot;

    public array $changes;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(
        public RequirementVersion $version,
        array $targetLabels = [],
    ) {
        $this->version->loadMissing(['requirement.creator', 'requirement.section', 'editor', 'changes']);
        $this->targetLabels = array_values(array_unique(array_filter($targetLabels)));
        $this->snapshot = [
            'requirement_id' => $this->version->requirement_id,
            'title' => $this->version->requirement->title,
            'version_no' => (int) $this->version->version_no,
            'instructor' => $this->version->editor?->full_name ?? 'Requirement instructor',
            'reason' => $this->version->change_reason,
            'changed_at' => $this->version->created_at?->format('F j, Y at g:i A') ?? 'Not available',
            'description' => $this->version->description,
            'instructions' => $this->version->instructions,
            'deadline' => $this->version->deadline?->format('Y-m-d H:i:s'),
            'submission_format' => $this->version->submission_format,
            'submission_method' => $this->version->submission_method,
        ];
        $this->changes = $this->version->changes
            ->map(fn ($change) => [
                'field' => $this->fieldLabel((string) $change->field_name),
                'previous' => $this->displayValue((string) $change->field_name, $change->old_value),
                'updated' => $this->displayValue((string) $change->field_name, $change->new_value),
            ])
            ->values()
            ->all();
    }

    public function build(): self
    {
        $title = $this->snapshot['title'];
        $versionNo = $this->snapshot['version_no'];

        return $this->subject("RequirementPulse: {$title} (v{$versionNo})")
            ->view('emails.requirement-update')
            ->text('emails.requirement-update-text');
    }

    private function fieldLabel(string $field): string
    {
        return match ($field) {
            'instructions' => 'Instructions',
            'deadline' => 'Deadline',
            'submission_format' => 'Submission format',
            'submission_method' => 'Submission method',
            'description' => 'Description',
            default => str_replace('_', ' ', ucwords($field, '_')),
        };
    }

    private function displayValue(string $field, mixed $value): string
    {
        if ($value === null || trim((string) $value) === '') {
            return 'Not specified';
        }
        if ($field === 'deadline') {
            try {
                return Carbon::parse($value)->format('F j, Y at g:i A');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        return Fields::normalize($field, $value) ?? 'Not specified';
    }
}
