<?php

namespace App\Services\Mail;

use App\Enums\MessageDirection;
use App\Enums\ThreadStatus;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailMessage;
use App\Models\EmailSend;
use App\Models\EmailThread;
use Carbon\CarbonImmutable;
use RuntimeException;
use Throwable;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Message;

/**
 * Lee el buzón de ventas por IMAP y guarda las respuestas como conversaciones.
 *
 * No borra ni marca leídos los correos del buzón: solo los copia. Deduplica por
 * message_id, así que puede correr cada pocos minutos sin duplicar nada.
 */
final class InboxSync
{
    public function isConfigured(): bool
    {
        return trim((string) config('obrava.mail.inbox.username')) !== ''
            && trim((string) config('obrava.mail.inbox.password')) !== '';
    }

    public function sync(): int
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Falta MAIL_INBOX_USERNAME o MAIL_INBOX_PASSWORD en el entorno.');
        }

        $config = [
            'host' => (string) config('obrava.mail.inbox.host'),
            'port' => (int) config('obrava.mail.inbox.imap_port'),
            'encryption' => 'ssl',
            'validate_cert' => true,
            'username' => (string) config('obrava.mail.inbox.username'),
            'password' => (string) config('obrava.mail.inbox.password'),
            'protocol' => 'imap',
        ];

        $client = (new ClientManager($config))->make($config);
        $client->connect();

        try {
            $folder = $client->getFolder((string) config('obrava.mail.inbox.folder', 'INBOX'));
            $messages = $folder->query()
                ->whereSince(CarbonImmutable::now()->subDays(max(1, (int) config('obrava.mail.inbox.days', 7))))
                ->leaveUnread()
                ->limit(max(1, (int) config('obrava.mail.inbox.limit', 50)))
                ->get();

            $created = 0;

            foreach ($messages as $message) {
                if ($this->store($message)) {
                    $created++;
                }
            }

            return $created;
        } finally {
            $client->disconnect();
        }
    }

    private function store(Message $message): bool
    {
        $from = $message->get('from')->first();
        $fromEmail = mb_strtolower(trim((string) ($from->mail ?? '')));

        if ($fromEmail === '') {
            return false;
        }

        $subject = $this->decode((string) $message->get('subject'));
        $receivedAt = $this->receivedAt($message);
        $messageId = trim((string) $message->get('message_id'));

        if ($messageId === '') {
            $messageId = 'synthetic-'.sha1($fromEmail.$subject.$receivedAt->toIso8601String()).'@obrava.local';
        }

        if (EmailMessage::query()->where('message_id', $messageId)->exists()) {
            return false;
        }

        $contact = EmailContact::query()->where('email', $fromEmail)->first();
        $thread = $this->resolveThread($contact, $fromEmail, $subject, (string) $message->get('in_reply_to'));

        $thread->messages()->create([
            'direction' => MessageDirection::Entrante->value,
            'from_email' => $fromEmail,
            'from_name' => $this->decode($from->personal ?? '') ?: null,
            'to_email' => $this->toEmail($message),
            'subject' => mb_substr($subject, 0, 255),
            'body_text' => $message->getTextBody() ?: null,
            'body_html' => $message->getHTMLBody() ?: null,
            'message_id' => $messageId,
            'in_reply_to' => trim((string) $message->get('in_reply_to')) ?: null,
            'received_at' => $receivedAt,
        ]);

        $thread->update([
            'last_message_at' => $receivedAt,
            'unread_count' => $thread->unread_count + 1,
            'status' => ThreadStatus::Abierto->value,
        ]);

        return true;
    }

    private function resolveThread(?EmailContact $contact, string $fromEmail, string $subject, string $inReplyTo): EmailThread
    {
        if ($inReplyTo !== '') {
            $parent = EmailMessage::query()->where('message_id', trim($inReplyTo, '<> '))->first();

            if ($parent?->thread !== null) {
                return $parent->thread;
            }
        }

        $normalized = $this->normalizeSubject($subject);

        $existing = EmailThread::query()
            ->when(
                $contact !== null,
                fn ($query) => $query->where('email_contact_id', $contact->id),
                fn ($query) => $query->whereHas(
                    'messages',
                    fn ($messages) => $messages->where('from_email', $fromEmail),
                ),
            )
            ->where('subject', $normalized)
            ->latest('last_message_at')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return EmailThread::create([
            'email_contact_id' => $contact?->id,
            'email_campaign_id' => $this->campaignFor($contact)?->id,
            'subject' => $normalized,
            'last_message_at' => now(),
            'unread_count' => 0,
            'status' => ThreadStatus::Abierto->value,
        ]);
    }

    private function campaignFor(?EmailContact $contact): ?EmailCampaign
    {
        if ($contact === null) {
            return null;
        }

        return EmailSend::query()
            ->where('email_contact_id', $contact->id)
            ->latest('id')
            ->first()
            ?->campaign;
    }

    private function toEmail(Message $message): ?string
    {
        $to = $message->get('to')->first();

        return $to !== null && isset($to->mail) ? mb_strtolower(trim((string) $to->mail)) : null;
    }

    private function receivedAt(Message $message): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($message->get('date')->toDate());
        } catch (Throwable) {
            return CarbonImmutable::now();
        }
    }

    private function normalizeSubject(string $subject): string
    {
        $clean = preg_replace('/^\s*((re|fw|fwd|rv)\s*:\s*)+/i', '', $subject) ?? '';
        $clean = trim($clean);

        return $clean === '' ? '(sin asunto)' : mb_substr($clean, 0, 255);
    }

    /**
     * Decodifica cabeceras MIME (=?UTF-8?Q?...?=) que llegan sin interpretar.
     */
    public function decode(string $value): string
    {
        $value = trim($value);

        if ($value === '' || ! str_contains($value, '=?')) {
            return $value;
        }

        $decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');

        if ($decoded === false) {
            $decoded = @mb_decode_mimeheader($value);
        }

        return trim((string) $decoded);
    }
}
