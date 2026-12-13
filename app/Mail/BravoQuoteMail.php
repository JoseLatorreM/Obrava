<?php

namespace App\Mail;

use App\Models\BravoQuote;
use App\Services\BravoQuote\BravoQuotePdfService;
use App\Settings\SiteSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BravoQuoteMail extends Mailable
{
    public function __construct(public readonly BravoQuote $quote) {}

    public function envelope(): Envelope
    {
        $settings = app(SiteSettings::class);
        $from = (string) config('obrava.mail.inbox.username');
        $from = $from !== '' ? $from : ($settings->sales_email ?: (string) config('mail.from.address'));
        $from = $from !== '' ? $from : 'ventas@obrava.cl';

        return new Envelope(
            from: new Address($from, 'OBRAVA.CL'),
            replyTo: [new Address($from, 'Ventas OBRAVA.CL')],
            subject: "Tu cotización {$this->quote->folio} — OBRAVA.CL",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.bravo-quote',
            with: [
                'quote' => $this->quote,
                'settings' => app(SiteSettings::class),
            ],
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $pdf = app(BravoQuotePdfService::class)->output($this->quote);

        return [
            Attachment::fromData(static fn (): string => $pdf, "OBRAVA-cotizacion-{$this->quote->folio}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
