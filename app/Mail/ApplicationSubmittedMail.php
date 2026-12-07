<?php

namespace App\Mail;

use App\Models\Application;
use App\Models\PortalUser;
use App\Support\IcMasker;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public PortalUser $portalUser,
        public Application $application,
        ?string $locale = null,
    ) {
        $this->locale($locale ?? app()->getLocale());
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.application_submitted.subject'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.application-submitted',
            with: [
                'applicantName' => $this->application->full_name ?? $this->portalUser->name,
                'applicantIc' => IcMasker::mask($this->application->ic_no ?? $this->portalUser->ic_no),
                'application' => $this->application,
            ],
        );
    }
}
