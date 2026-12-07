<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailTestCommandTest extends TestCase
{
    public function test_mail_test_rejects_invalid_email(): void
    {
        $this->artisan('mail:test', ['email' => 'not-an-email'])
            ->expectsOutputToContain('Invalid email address')
            ->assertFailed();
    }

    public function test_mail_test_reports_success_with_smtp_mailer(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp']);

        $this->artisan('mail:test', ['email' => 'recipient@example.com'])
            ->expectsOutputToContain('Test email sent to recipient@example.com.')
            ->assertSuccessful();
    }
}
