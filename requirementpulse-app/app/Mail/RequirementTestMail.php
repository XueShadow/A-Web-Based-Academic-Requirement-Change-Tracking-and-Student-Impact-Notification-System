<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class RequirementTestMail extends Mailable
{
    public function build(): self
    {
        return $this->subject('RequirementPulse - SMTP test')
            ->view('emails.smtp-test')
            ->text('emails.smtp-test-text');
    }
}
