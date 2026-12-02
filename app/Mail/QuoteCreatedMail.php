<?php

namespace App\Mail;

use App\Models\Quote;
use App\Settings\SiteSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class QuoteCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Quote $quote,
        public readonly bool $isInternal = false,
    ) {}

    public function envelope(): Envelope
    {
        $prefix = $this->isInternal ? '[Nueva Cotización] ' : 'Solicitud de cotización ';
        $salesEmail = app(SiteSettings::class)->sales_email;

        return new Envelope(
            replyTo: $salesEmail ? [new Address($salesEmail, 'Ventas OBRAVA.CL')] : [],
            subject: "{$prefix}{$this->quote->number} — OBRAVA.CL",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cotizacion-creada',
        );
    }
}
