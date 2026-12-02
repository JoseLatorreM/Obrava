<?php

namespace App\Mail;

use App\Models\Order;
use App\Settings\SiteSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Order $order,
    ) {}

    public function envelope(): Envelope
    {
        $salesEmail = app(SiteSettings::class)->sales_email;

        return new Envelope(
            replyTo: $salesEmail ? [new Address($salesEmail, 'Ventas OBRAVA.CL')] : [],
            subject: "Confirmación de pedido {$this->order->number} — OBRAVA.CL",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pedido-confirmado',
        );
    }
}
