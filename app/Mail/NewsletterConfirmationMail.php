<?php

namespace App\Mail;

use App\Models\EmailContact;
use App\Support\NewsletterSegments;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * Correo de doble opt-in de la newsletter.
 *
 * El enlace es temporal y firmado: solo confirma ese contacto y no requiere
 * sesión. La baja se maneja después con el enlace de cada envío mensual.
 */
class NewsletterConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly EmailContact $contact,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirma tu suscripción a la newsletter de OBRAVA.CL',
        );
    }

    public function content(): Content
    {
        $meta = $this->contact->meta ?? [];
        $segment = (string) ($meta['segment'] ?? NewsletterSegments::GENERAL);

        return new Content(
            view: 'emails.newsletter-confirmation',
            with: [
                'email' => $this->contact->email,
                'segmentLabel' => NewsletterSegments::label($segment),
                'confirmUrl' => URL::temporarySignedRoute(
                    'newsletter.confirm',
                    now()->addDays(7),
                    ['contact' => $this->contact->id],
                ),
            ],
        );
    }
}
