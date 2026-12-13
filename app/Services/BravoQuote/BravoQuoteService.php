<?php

namespace App\Services\BravoQuote;

use App\Enums\BravoQuoteChannel;
use App\Enums\BravoQuoteStatus;
use App\Mail\BravoQuoteFollowUpMail;
use App\Mail\BravoQuoteMail;
use App\Models\BravoQuote;
use App\Services\AuditLogger;
use App\Services\PublicQuote\Data\PublicQuoteDraft;
use App\Services\WhatsApp\Contracts\WhatsAppGateway;
use App\Settings\SiteSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Persiste, envía y sigue cotizaciones BRAVO.
 *
 * La IA nunca fija precios: el snapshot llega resuelto por PublicQuoteService
 * y aquí solo se congela, se envía y se agenda el seguimiento.
 */
final class BravoQuoteService
{
    public function __construct(
        private readonly WhatsAppGateway $whatsapp,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{name: string, email: ?string, phone: ?string, company: ?string}  $contact
     */
    public function send(PublicQuoteDraft $draft, array $contact, BravoQuoteChannel $channel): BravoQuote
    {
        $settings = app(SiteSettings::class);
        $expiryDays = max(1, (int) config('obrava.bravo_quotes.expiry_days', 30));

        $draft = new PublicQuoteDraft(
            token: $draft->token,
            lines: $draft->lines,
            sourceText: $draft->sourceText,
            createdAt: $draft->createdAt,
            expiresAt: CarbonImmutable::now()->addDays($expiryDays),
        );

        $quote = BravoQuote::create([
            'token' => $draft->token,
            'contact_name' => trim((string) $contact['name']),
            'contact_email' => $this->cleanEmail($contact['email'] ?? null),
            'contact_phone' => $this->cleanPhone($contact['phone'] ?? null),
            'company' => $this->cleanText($contact['company'] ?? null),
            'channel' => $channel,
            'status' => BravoQuoteStatus::Pendiente,
            'payload' => array_merge($draft->toArray(), [
                'consent' => [
                    'accepted_at' => now()->toIso8601String(),
                    'version' => '2026-12-12',
                ],
            ]),
            'net_subtotal' => $draft->netSubtotal(),
            'tax' => $draft->tax((int) $settings->tax_rate),
            'total' => $draft->total((int) $settings->tax_rate),
            'consent_at' => now(),
            'expires_at' => $draft->expiresAt,
        ]);

        try {
            $this->deliver($quote);
        } catch (Throwable $exception) {
            $quote->update([
                'status' => BravoQuoteStatus::Fallida,
                'last_error' => mb_substr($exception->getMessage(), 0, 1000),
            ]);

            report($exception);

            throw $exception;
        }

        $followUpDays = max(1, (int) config('obrava.bravo_quotes.follow_up_days', 3));

        $quote->update([
            'status' => BravoQuoteStatus::Enviada,
            'sent_at' => now(),
            'next_follow_up_at' => now()->addDays($followUpDays),
            'last_error' => null,
        ]);

        $this->audit->log(
            eventType: 'bravo_quote.sent',
            auditable: $quote,
            after: [
                'folio' => $quote->folio,
                'channel' => $quote->channel->value,
                'total' => $quote->total,
            ],
        );

        return $quote->refresh();
    }

    public function resend(BravoQuote $quote): void
    {
        if (! $quote->isResendable()) {
            throw new \RuntimeException('La cotización ya está cerrada o respondida.');
        }

        $this->deliver($quote);

        $quote->update([
            'sent_at' => $quote->sent_at ?? now(),
            'next_follow_up_at' => $quote->next_follow_up_at ?? now()->addDays(
                max(1, (int) config('obrava.bravo_quotes.follow_up_days', 3))
            ),
            'status' => BravoQuoteStatus::Enviada,
            'last_error' => null,
        ]);

        $this->audit->log(
            eventType: 'bravo_quote.resent',
            auditable: $quote,
            after: ['folio' => $quote->folio, 'channel' => $quote->channel->value],
        );
    }

    public function sendFollowUp(BravoQuote $quote): void
    {
        if (! $quote->isOpen() || $quote->responded_at !== null || $quote->follow_up_opt_out_at !== null) {
            return;
        }

        if ($quote->follow_up_count >= 2) {
            $this->close($quote, 'Seguimiento finalizado sin respuesta.');

            return;
        }

        $sequence = $quote->follow_up_count + 1;

        if ($quote->channel === BravoQuoteChannel::Email && $quote->contact_email) {
            $this->sendMail($quote, $sequence);
        } elseif ($quote->contact_phone) {
            $this->whatsapp->sendText($quote->contact_phone, $this->whatsappFollowUpMessage($quote, $sequence));
        } elseif ($quote->contact_email) {
            $this->sendMail($quote, $sequence);
        } else {
            $this->close($quote, 'Sin canal de contacto para seguimiento.');

            return;
        }

        $secondDays = max(
            (int) config('obrava.bravo_quotes.follow_up_days', 3) + 1,
            (int) config('obrava.bravo_quotes.second_follow_up_days', 7),
        );
        $closeDays = max($secondDays + 1, (int) config('obrava.bravo_quotes.close_days', 14));

        $quote->update([
            'follow_up_count' => $sequence,
            'next_follow_up_at' => $sequence === 1
                ? now()->addDays($secondDays - (int) config('obrava.bravo_quotes.follow_up_days', 3))
                : now()->addDays($closeDays - $secondDays),
        ]);

        $this->audit->log(
            eventType: 'bravo_quote.follow_up',
            auditable: $quote,
            after: ['sequence' => $sequence, 'channel' => $quote->channel->value],
        );
    }

    public function close(BravoQuote $quote, ?string $reason = null): void
    {
        $quote->update([
            'status' => BravoQuoteStatus::Cerrada,
            'closed_at' => now(),
            'next_follow_up_at' => null,
            'last_error' => $reason !== null ? mb_substr($reason, 0, 1000) : $quote->last_error,
        ]);

        $this->audit->log(
            eventType: 'bravo_quote.closed',
            auditable: $quote,
            reason: $reason,
        );
    }

    public function optOut(BravoQuote $quote): void
    {
        $quote->update([
            'follow_up_opt_out_at' => now(),
            'status' => BravoQuoteStatus::Cerrada,
            'closed_at' => now(),
            'next_follow_up_at' => null,
        ]);

        $this->audit->log(
            eventType: 'bravo_quote.opt_out',
            auditable: $quote,
            reason: 'El solicitante pidió detener el seguimiento.',
        );
    }

    private function deliver(BravoQuote $quote): void
    {
        if ($quote->channel === BravoQuoteChannel::Email) {
            if (! $quote->contact_email) {
                throw new \RuntimeException('Falta el correo del solicitante.');
            }

            $this->assertEmailTransport();

            Mail::mailer($this->transactionalMailer())
                ->to($quote->contact_email)
                ->send(new BravoQuoteMail($quote));

            return;
        }

        if (! $quote->contact_phone) {
            throw new \RuntimeException('Falta el WhatsApp del solicitante.');
        }

        if (! $this->whatsapp->isConfigured()) {
            throw new \RuntimeException('WhatsApp no está configurado. Envía la cotización por correo.');
        }

        try {
            $this->deliverWhatsAppDocument($quote);
        } catch (Throwable $exception) {
            // Si el PDF no se puede enviar, la cotización igual llega como enlace.
            report($exception);
            $this->whatsapp->sendText($quote->contact_phone, $this->whatsappMessage($quote));
        }
    }

    private function deliverWhatsAppDocument(BravoQuote $quote): void
    {
        $pdf = app(BravoQuotePdfService::class)->output($quote);
        $maxBytes = max(0, (int) config('obrava.whatsapp.media.max_bytes', 10 * 1024 * 1024));

        if ($maxBytes > 0 && strlen($pdf) > $maxBytes) {
            throw new \RuntimeException('El PDF supera el tamaño máximo para WhatsApp.');
        }

        $this->whatsapp->sendDocument(
            phone: (string) $quote->contact_phone,
            content: $pdf,
            filename: "OBRAVA-cotizacion-{$quote->folio}.pdf",
            mimetype: 'application/pdf',
            caption: $this->whatsappCaption($quote),
            idempotencyKey: 'bravo-quote-doc-'.$quote->token.'-'.now()->getTimestampMs(),
        );
    }

    private function sendMail(BravoQuote $quote, int $sequence): void
    {
        if (! $quote->contact_email) {
            throw new \RuntimeException('Falta el correo del solicitante.');
        }

        $this->assertEmailTransport();

        Mail::mailer($this->transactionalMailer())
            ->to($quote->contact_email)
            ->send(new BravoQuoteFollowUpMail($quote, $sequence));
    }

    private function transactionalMailer(): string
    {
        $mailer = trim((string) config('obrava.mail.transactional_mailer'));

        return $mailer !== '' ? $mailer : (string) config('mail.default', 'log');
    }

    private function assertEmailTransport(): void
    {
        if ($this->transactionalMailer() === 'log' && app()->isProduction()) {
            throw new \RuntimeException(
                'El correo transaccional no está configurado. Define RESEND_API_KEY u OBRAVA_MAIL_TRANSACTIONAL_MAILER=resend.'
            );
        }
    }

    private function whatsappCaption(BravoQuote $quote): string
    {
        $executive = config('obrava.bravo_quotes.executive');

        return "Hola {$quote->contact_name}, te compartimos tu cotización {$quote->folio}. "
            ."Puedes revisarla aquí: {$quote->quoteUrl()}\n\n"
            ."Si necesitas ayuda, responde este mensaje o escribe a {$executive['name']}, {$executive['title']}, a {$executive['email']}.";
    }

    private function whatsappMessage(BravoQuote $quote): string
    {
        $executive = config('obrava.bravo_quotes.executive');

        return "Hola {$quote->contact_name}, tu cotización {$quote->folio} está lista: {$quote->quoteUrl()}\n\n"
            ."PDF: {$quote->pdfUrl()}\n\n"
            ."Si necesitas ayuda, responde este mensaje o escribe a {$executive['name']}, {$executive['title']}, a {$executive['email']}.";
    }

    private function whatsappFollowUpMessage(BravoQuote $quote, int $sequence): string
    {
        $executive = config('obrava.bravo_quotes.executive');
        $intro = $sequence === 1
            ? 'Han pasado unos días desde que enviamos tu cotización.'
            : 'Seguimos disponibles para ayudarte con tu cotización.';

        $optOut = URL::temporarySignedRoute(
            'bravo.quote.optout',
            now()->addDays(60),
            ['token' => $quote->token],
        );

        return "Hola {$quote->contact_name}. {$intro} Puedes revisarla aquí: {$quote->quoteUrl()}\n\n"
            ."Si necesitas ayuda, responde este mensaje o escribe a {$executive['name']}, {$executive['title']}, a {$executive['email']}.\n\n"
            ."Para no recibir más seguimiento: {$optOut}";
    }

    private function cleanEmail(mixed $email): ?string
    {
        $email = mb_strtolower(trim((string) $email));

        return $email !== '' ? $email : null;
    }

    private function cleanPhone(mixed $phone): ?string
    {
        $phone = trim((string) $phone);

        return $phone !== '' ? $phone : null;
    }

    private function cleanText(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? mb_substr($value, 0, 255) : null;
    }
}
