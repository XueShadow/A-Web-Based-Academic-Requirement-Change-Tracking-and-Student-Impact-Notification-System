<?php

use App\Mail\RequirementTestMail;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mail:test {recipient}', function (string $recipient) {
    $recipient = trim($recipient);
    if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $this->error('The recipient address is invalid.');
        return self::INVALID;
    }

    $mailer = (string) config('mail.default');
    $host = $mailer === 'smtp'
        ? (string) config('mail.mailers.smtp.host')
        : null;
    $from = (string) config('mail.from.address');

    if ($mailer === 'smtp' && (
        ! $host
        || ! config('mail.mailers.smtp.username')
        || ! config('mail.mailers.smtp.password')
        || ! filter_var($from, FILTER_VALIDATE_EMAIL)
    )) {
        $this->error('SMTP is not fully configured. Set MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD, and MAIL_FROM_ADDRESS.');
        return self::FAILURE;
    }

    try {
        Mail::to($recipient)->send(new RequirementTestMail());
        $this->info("SMTP test email sent successfully to {$recipient}.");
        return self::SUCCESS;
    } catch (\Throwable $exception) {
        $this->error('SMTP test email failed.');
        $this->warn('Check Gmail 2-Step Verification, App Password, host/port, network access, and Laravel logs.');
        report($exception);
        return self::FAILURE;
    }
})->purpose('Send a test email using the configured Laravel mailer');
