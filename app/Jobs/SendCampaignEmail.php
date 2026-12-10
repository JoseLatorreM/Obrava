<?php

namespace App\Jobs;

use App\Enums\ContactStatus;
use App\Enums\SendStatus;
use App\Mail\CampaignMail;
use App\Models\EmailSend;
use App\Models\EmailSuppression;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envía un correo de campaña a un destinatario.
 *
 * La fila `email_sends` es única por campaña y contacto, así que un reintento
 * no puede duplicar el envío.
 */
class SendCampaignEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public readonly int $sendId,
    ) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new RateLimited('campaign-mail')];
    }

    public function handle(): void
    {
        $send = EmailSend::query()->with(['campaign', 'contact'])->find($this->sendId);

        if ($send === null || $send->status !== SendStatus::EnCola) {
            return;
        }

        $campaign = $send->campaign;
        $contact = $send->contact;

        if ($campaign === null || $contact === null) {
            $send->update([
                'status' => SendStatus::Omitido->value,
                'error' => 'Sin campaña o contacto asociado.',
            ]);

            return;
        }

        if ($contact->status !== ContactStatus::Suscrito
            || EmailSuppression::query()->forEmail($contact->email)->exists()) {
            $send->update([
                'status' => SendStatus::Omitido->value,
                'error' => 'El contacto no es elegible.',
            ]);

            return;
        }

        try {
            Mail::mailer('campaigns')
                ->to($contact->email)
                ->send(new CampaignMail($campaign, $contact));

            $send->update([
                'status' => SendStatus::Enviado->value,
                'sent_at' => now(),
                'error' => null,
            ]);

            $campaign->increment('sent_count');
        } catch (Throwable $exception) {
            $message = $exception->getMessage();

            // Cupo agotado: se libera la fila para reintentar el día siguiente.
            if (str_contains($message, '429') || stripos($message, 'quota') !== false) {
                $send->delete();
                report($exception);

                return;
            }

            $send->update([
                'status' => SendStatus::Fallido->value,
                'error' => mb_substr($message, 0, 500),
            ]);

            $campaign->increment('failed_count');

            report($exception);
        }
    }
}
