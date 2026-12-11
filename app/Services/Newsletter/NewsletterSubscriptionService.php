<?php

namespace App\Services\Newsletter;

use App\Enums\ContactStatus;
use App\Enums\SuppressionReason;
use App\Mail\NewsletterConfirmationMail;
use App\Models\EmailContact;
use App\Models\EmailList;
use App\Models\EmailSuppression;
use App\Services\Analytics\AnalyticsRecorder;
use App\Support\NewsletterSegments;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Suscripción a la newsletter con doble opt-in.
 *
 * El contacto queda en `pending` hasta que confirma desde el correo. Nunca
 * envía a rebotados, quejas o bloqueos manuales; una baja previa se reactiva
 * solo con una confirmación explícita nueva.
 */
final class NewsletterSubscriptionService
{
    private const RESEND_WINDOW_MINUTES = 60;

    public function __construct(
        private readonly AnalyticsRecorder $analytics,
    ) {}

    /**
     * Registra el correo y envía el enlace de confirmación.
     *
     * El controlador responde siempre con un mensaje genérico para no revelar
     * si el correo existe en la base.
     */
    public function subscribe(string $email, string $segment, ?string $name = null, ?string $source = null): void
    {
        $email = mb_strtolower(trim($email));
        $segment = NewsletterSegments::isValid($segment) ? $segment : NewsletterSegments::GENERAL;

        if ($this->isBlocked($email)) {
            return;
        }

        $list = $this->listFor($segment);

        $contact = EmailContact::firstOrCreate(
            ['email_list_id' => $list->id, 'email' => $email],
            [
                'status' => ContactStatus::Pendiente->value,
                'consent_source' => $source,
                'meta' => ['segment' => $segment],
            ],
        );

        if ($contact->status === ContactStatus::Suscrito) {
            return;
        }

        if (in_array($contact->status, [ContactStatus::Rebotado, ContactStatus::Queja], true)) {
            return;
        }

        if (! $this->mayResend($contact)) {
            return;
        }

        $meta = $contact->meta ?? [];
        $meta['segment'] = $segment;
        $meta['confirmation_sent_at'] = now()->toIso8601String();

        $contact->update([
            'name' => $name !== null && trim($name) !== '' ? mb_substr(trim($name), 0, 160) : $contact->name,
            'status' => ContactStatus::Pendiente->value,
            'consent_source' => $source,
            'meta' => $meta,
        ]);

        try {
            Mail::to($email)->send(new NewsletterConfirmationMail($contact->fresh()));
        } catch (Throwable $exception) {
            Log::warning('No se pudo enviar la confirmación de newsletter.', [
                'email' => $email,
                'error' => $exception->getMessage(),
            ]);
        }

        $this->analytics->record(
            'generate_lead',
            ['source' => 'newsletter', 'segment' => $segment],
            dedupeKey: $email,
            dedupeSeconds: 3600,
        );
    }

    /**
     * Activa la suscripción desde el enlace firmado del correo.
     *
     * @return bool `true` si la activó ahora; `false` si ya estaba suscrita.
     */
    public function confirm(EmailContact $contact): bool
    {
        if (! in_array($contact->status, [ContactStatus::Pendiente, ContactStatus::Baja], true)) {
            return false;
        }

        $meta = $contact->meta ?? [];
        $meta['confirmed_at'] = now()->toIso8601String();

        $contact->update([
            'status' => ContactStatus::Suscrito->value,
            'consent_at' => now(),
            'meta' => $meta,
        ]);

        // Una baja anterior deja de bloquear porque la persona volvió a
        // suscribirse y confirmó el correo.
        EmailSuppression::query()
            ->forEmail($contact->email)
            ->where('reason', SuppressionReason::Baja->value)
            ->delete();

        return true;
    }

    private function listFor(string $segment): EmailList
    {
        $list = EmailList::firstOrCreate(
            ['name' => NewsletterSegments::listName($segment)],
            [
                'description' => NewsletterSegments::description($segment),
                'source' => 'formulario newsletter',
                'is_newsletter' => true,
            ],
        );

        if (! $list->is_newsletter) {
            $list->update(['is_newsletter' => true]);
        }

        return $list;
    }

    private function isBlocked(string $email): bool
    {
        return EmailSuppression::query()
            ->forEmail($email)
            ->whereIn('reason', [
                SuppressionReason::ReboteDuro->value,
                SuppressionReason::Queja->value,
                SuppressionReason::Manual->value,
            ])
            ->exists();
    }

    private function mayResend(EmailContact $contact): bool
    {
        $meta = $contact->meta ?? [];
        $sentAt = $meta['confirmation_sent_at'] ?? null;

        if (! is_string($sentAt) || $sentAt === '') {
            return true;
        }

        return now()->diffInMinutes(\Illuminate\Support\Carbon::parse($sentAt), true) >= self::RESEND_WINDOW_MINUTES;
    }
}
