<?php

namespace App\Mail;

use App\Models\Company;
use App\Models\Membership;
use App\Settings\SiteSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CompanyInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Membership $membership,
        public readonly Company $company,
        public readonly string $acceptUrl,
    ) {}

    public function envelope(): Envelope
    {
        $salesEmail = app(SiteSettings::class)->sales_email;

        return new Envelope(
            replyTo: $salesEmail ? [new Address($salesEmail, 'OBRAVA.CL Empresas')] : [],
            subject: "Invitación a {$this->company->business_name} en OBRAVA.CL",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invitacion-empresa.invitacion-empresa',
        );
    }
}
