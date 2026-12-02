<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class BankTransferDeclaredMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Payment $payment,
        public readonly Order $order,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Transferencia declarada · Orden {$this->order->number} — OBRAVA.CL",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.transferencia-declarada',
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        if (! $this->payment->receipt_path || ! Storage::disk('local')->exists($this->payment->receipt_path)) {
            return [];
        }

        return [
            Attachment::fromPath(Storage::disk('local')->path($this->payment->receipt_path))
                ->as($this->payment->receipt_original_name ?: 'comprobante.pdf')
                ->withMime($this->payment->receipt_mime ?: 'application/octet-stream'),
        ];
    }
}
