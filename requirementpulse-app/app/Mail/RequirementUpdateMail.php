<?php

namespace App\Mail;

use App\Models\RequirementVersion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RequirementUpdateMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public array $targetLabels;
    public int $tries = 3;
    public array $backoff = [60, 300];

    public function __construct(
        public RequirementVersion $version,
        array $targetLabels = [],
    ) {
        $this->version->loadMissing(['requirement.creator', 'requirement.section', 'editor', 'changes', 'targets']);
        $this->targetLabels = array_values(array_unique(array_filter($targetLabels)));
    }

    public function build(): self
    {
        $this->version->loadMissing(['requirement.creator', 'requirement.section', 'editor', 'changes', 'targets']);
        $title = $this->version->requirement->title;
        $versionNo = $this->version->version_no;

        return $this->subject("RequirementPulse: {$title} (v{$versionNo})")
            ->view('emails.requirement-update')
            ->text('emails.requirement-update-text');
    }
}
