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
    if ($mailer !== 'smtp') {
        $this->error("MAIL_MAILER={$mailer} is not SMTP. Set MAIL_MAILER=smtp and configure Gmail before running this SMTP test.");
        return self::FAILURE;
    }

    $host = (string) config('mail.mailers.smtp.host');
    $port = config('mail.mailers.smtp.port');
    $username = (string) config('mail.mailers.smtp.username');
    $password = (string) config('mail.mailers.smtp.password');
    $from = (string) config('mail.from.address');

    $missing = [];
    if ($host === '') $missing[] = 'MAIL_HOST';
    if (! is_numeric($port) || (int) $port < 1 || (int) $port > 65535) $missing[] = 'MAIL_PORT';
    if ($username === '') $missing[] = 'MAIL_USERNAME';
    if ($password === '') $missing[] = 'MAIL_PASSWORD';
    if (! filter_var($from, FILTER_VALIDATE_EMAIL)) $missing[] = 'MAIL_FROM_ADDRESS';
    if ($missing) {
        $this->error('SMTP is not fully configured. Missing or invalid: ' . implode(', ', $missing) . '.');
        return self::FAILURE;
    }

    try {
        Mail::to($recipient)->send(new RequirementTestMail());
        $this->info("Configuration valid and SMTP transport accepted the test message for {$recipient}. Delivery to the recipient's inbox is not confirmed.");
        return self::SUCCESS;
    } catch (\Throwable $exception) {
        $message = strtolower($exception->getMessage());
        if (str_contains($message, 'authentication') || str_contains($message, 'username') || str_contains($message, 'password') || str_contains($message, '535')) {
            $this->error('SMTP authentication failed.');
        } elseif (str_contains($message, 'timed out') || str_contains($message, 'connection') || str_contains($message, 'could not connect') || str_contains($message, 'dns')) {
            $this->error('SMTP connection failed.');
        } elseif (str_contains($message, 'recipient') || str_contains($message, 'mailbox') || str_contains($message, '550')) {
            $this->error('SMTP recipient or sender delivery was rejected.');
        } else {
            $this->error('SMTP delivery could not be verified.');
        }
        $this->warn('Check Gmail 2-Step Verification, App Password, host/port, sender address, network access, and Laravel logs.');
        report($exception);
        return self::FAILURE;
    }
})->purpose('Send a test email using the configured Laravel mailer');
