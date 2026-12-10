<?php

namespace App\Services\Mail;

use App\Enums\MessageDirection;
use App\Mail\ThreadReplyMail;
use App\Models\EmailMessage;
use App\Models\EmailThread;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Responde un hilo desde el buzón real de ventas.
 *
 * Usa el mailer `mailbox` (SMTP del hosting), no Resend: así la respuesta queda
 * en la carpeta Enviados y el cliente la ve dentro de la misma conversación.
 */
final class ReplySender
{
    public function send(EmailThread $thread, string $body, array $files = []): EmailMessage
    {
        $body = trim($body);

        if ($body === '') {
            throw new RuntimeException('La respuesta no puede estar vacía.');
        }

        $lastInbound = $thread->messages()
            ->where('direction', MessageDirection::Entrante->value)
            ->latest('id')
            ->first();

        $recipient = $thread->contact?->email ?: $lastInbound?->from_email;

        if ($recipient === null || $recipient === '') {
            throw new RuntimeException('El hilo no tiene un destinatario válido.');
        }

        $messageId = (string) Str::uuid().'@obrava.cl';
        $subject = $this->replySubject($thread->subject);

        Mail::mailer('mailbox')
            ->to($recipient)
            ->send(new ThreadReplyMail($thread, $body, $lastInbound, $messageId, $subject, $files));

        $message = $thread->messages()->create([
            'direction' => MessageDirection::Saliente->value,
            'from_email' => (string) config('obrava.mail.inbox.username'),
            'from_name' => 'OBRAVA',
            'to_email' => $recipient,
            'subject' => $subject,
            'body_text' => $body,
            'body_html' => nl2br(e($body)),
            'message_id' => $messageId,
            'in_reply_to' => $lastInbound?->message_id,
            'attachments' => $files === [] ? null : array_values(array_map(
                fn (array $file): array => [
                    'path' => $file['path'] ?? null,
                    'name' => $file['name'] ?? null,
                    'mime' => $file['mime'] ?? null,
                    'size' => $file['size'] ?? null,
                ],
                $files,
            )),
            'sent_at' => now(),
        ]);

        $thread->update([
            'last_message_at' => now(),
            'unread_count' => 0,
        ]);

        return $message;
    }

    private function replySubject(string $subject): string
    {
        $subject = trim($subject);

        if (preg_match('/^\s*re\s*:/i', $subject) === 1) {
            return $subject;
        }

        return 'Re: '.$subject;
    }
}
