<?php

namespace App\Mail;

use App\Models\EmailMessage;
use App\Models\EmailThread;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\Storage;

/**
 * Respuesta a un hilo de la bandeja, enviada por el buzón real de ventas.
 */
class ThreadReplyMail extends Mailable
{
    public function __construct(
        public readonly EmailThread $thread,
        public readonly string $body,
        public readonly ?EmailMessage $inReplyTo,
        public readonly string $messageId,
        public readonly string $subject,
        public readonly array $files = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                (string) config('obrava.mail.inbox.username'),
                'OBRAVA',
            ),
            subject: $this->subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: nl2br(e($this->body)),
            text: $this->body,
        );
    }

    public function headers(): Headers
    {
        $parentId = $this->inReplyTo?->message_id;

        return new Headers(
            messageId: $this->messageId,
            references: $parentId !== null ? [$parentId] : [],
            text: $parentId !== null
                ? ['In-Reply-To' => '<'.trim($parentId, '<> ').'>']
                : [],
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $disk = Storage::disk('local');
        $attachments = [];

        foreach ($this->files as $file) {
            $path = $file['path'] ?? null;

            if (! is_string($path) || ! $disk->exists($path)) {
                continue;
            }

            $attachment = Attachment::fromPath($disk->path($path));

            if (! empty($file['name'])) {
                $attachment->as((string) $file['name']);
            }

            if (! empty($file['mime'])) {
                $attachment->withMime((string) $file['mime']);
            }

            $attachments[] = $attachment;
        }

        return $attachments;
    }
}
