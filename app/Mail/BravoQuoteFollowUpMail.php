<?php

namespace App\Mail;

use App\Models\BravoQuote;
use App\Settings\SiteSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;

class BravoQuoteFollowUpMail extends Mailable
{
    public readonly string $unsubscribeUrl;

    public function __construct(
        public readonly BravoQuote $quote,
        public readonly int $sequence,
    ) {
        $this->unsubscribeUrl = URL::temporarySignedRoute(
            'bravo.quote.optout',
            now()->addDays(60),
            ['token' => $quote->token],
        );
    }

    public function envelope(): Envelope
    {
        $settings = app(SiteSettings::class);
        $from = (string) config('obrava.mail.inbox.username');
        $from = $from !== '' ? $from : ($settings->sales_email ?: (string) config('mail.from.address'));
        $from = $from !== '' ? $from : 'ventas@obrava.cl';

        return new Envelope(
            from: new Address($from, 'OBRAVA.CL'),
            replyTo: [new Address($from, 'Ventas OBRAVA.CL')],
            subject: $this->sequence === 1
                ? "¿Necesitas ayuda con tu cotización {$this->quote->folio}?"
                : "Seguimos disponibles para tu cotización {$this->quote->folio}",
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl.'>',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.bravo-quote-followup',
            with: [
                'quote' => $this->quote,
                'sequence' => $this->sequence,
                'unsubscribeUrl' => $this->unsubscribeUrl,
                'settings' => app(SiteSettings::class),
            ],
        );
    }
}
