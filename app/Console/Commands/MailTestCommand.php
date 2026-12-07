<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailTestCommand extends Command
{
    protected $signature = 'mail:test
                            {email : Recipient email address}
                            {--subject=Ujian SMTP J-ZAKAT : Subject line}';

    protected $description = 'Send a test email using the configured mailer';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("Invalid email address: {$email}");

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default', 'log');
        $host = (string) config('mail.mailers.smtp.host', '');
        $port = (string) config('mail.mailers.smtp.port', '');
        $from = (string) config('mail.from.address', '');
        $subject = (string) $this->option('subject');

        $this->table(
            ['Setting', 'Value'],
            [
                ['Mailer', $mailer],
                ['SMTP host', $host !== '' ? $host : '-'],
                ['SMTP port', $port !== '' ? $port : '-'],
                ['From address', $from !== '' ? $from : '-'],
                ['Recipient', $email],
            ]
        );

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->warn("MAIL_MAILER={$mailer}: the message will not be delivered to a real inbox.");
        }

        try {
            Mail::raw(
                "Ujian SMTP J-ZAKAT\n\nMasa: ".now()->toDateTimeString()."\nURL: ".config('app.url'),
                function ($message) use ($email, $subject): void {
                    $message->to($email)->subject($subject);
                }
            );
        } catch (Throwable $e) {
            $this->error('Test email failed: '.$e->getMessage());
            report($e);

            return self::FAILURE;
        }

        if ($mailer === 'log') {
            $this->info('Test email written to the log. Check storage/logs/laravel.log.');
        } else {
            $this->info("Test email sent to {$email}.");
        }

        return self::SUCCESS;
    }
}
