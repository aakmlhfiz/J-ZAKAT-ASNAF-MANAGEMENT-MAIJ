<?php

namespace Tests\Feature;

use App\Mail\ApplicationApprovedMail;
use App\Mail\ApplicationRejectedMail;
use App\Mail\ApplicationSubmittedMail;
use App\Mail\NewApplicantRegisteredMail;
use App\Mail\PortalUserWelcomeMail;
use App\Mail\SalaryUpdateReminderMail;
use App\Models\Application;
use App\Models\PortalUser;
use App\Models\ProfilAsnaf;
use Tests\TestCase;

class MailPiiMaskingTest extends TestCase
{
    private const FULL_IC = '900101015555';

    private const MASKED_IC = '******-**-5555';

    public function test_portal_welcome_email_masks_the_ic(): void
    {
        $html = (new PortalUserWelcomeMail($this->portalUser()))->render();

        $this->assertStringNotContainsString(self::FULL_IC, $html);
        $this->assertStringContainsString(self::MASKED_IC, $html);
    }

    public function test_new_applicant_email_masks_the_ic(): void
    {
        $html = (new NewApplicantRegisteredMail($this->portalUser(), 'ms'))->render();

        $this->assertStringNotContainsString(self::FULL_IC, $html);
        $this->assertStringContainsString(self::MASKED_IC, $html);
    }

    public function test_application_submitted_email_masks_the_ic(): void
    {
        $html = (new ApplicationSubmittedMail(
            $this->portalUser(),
            $this->application(),
            'ms',
        ))->render();

        $this->assertStringNotContainsString(self::FULL_IC, $html);
        $this->assertStringContainsString(self::MASKED_IC, $html);
    }

    public function test_salary_reminder_email_masks_the_ic(): void
    {
        $html = (new SalaryUpdateReminderMail($this->application(), 12, 'ms'))->render();

        $this->assertStringNotContainsString(self::FULL_IC, $html);
        $this->assertStringContainsString(self::MASKED_IC, $html);
    }

    public function test_approval_and_rejection_attachments_do_not_use_the_full_ic(): void
    {
        $profil = new ProfilAsnaf([
            'nama' => 'Pemohon Ujian',
            'ic' => self::FULL_IC,
        ]);

        $approved = new ApplicationApprovedMail($profil, 'letters/test.pdf', 'ms');
        $rejected = new ApplicationRejectedMail($profil, 'letters/test.pdf', 'ms');

        $this->assertSame('Surat-Kelulusan-MAIJ.pdf', $approved->attachments()[0]->as);
        $this->assertSame('Notis-Penolakan-MAIJ.pdf', $rejected->attachments()[0]->as);
    }

    private function portalUser(): PortalUser
    {
        return new PortalUser([
            'name' => 'Pemohon Ujian',
            'email' => 'pemohon-ujian@example.com',
            'ic_no' => self::FULL_IC,
            'phone' => '0123456789',
            'language' => 'ms',
        ]);
    }

    private function application(): Application
    {
        return new Application([
            'application_no' => 'UJIAN-SMTP-001',
            'full_name' => 'Pemohon Ujian',
            'ic_no' => self::FULL_IC,
            'email' => 'pemohon-ujian@example.com',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
    }
}
