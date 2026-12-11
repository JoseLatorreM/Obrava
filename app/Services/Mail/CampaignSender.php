<?php

namespace App\Services\Mail;

use App\Enums\CampaignStatus;
use App\Enums\ContactStatus;
use App\Enums\SendStatus;
use App\Jobs\SendCampaignEmail;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailSend;
use App\Models\EmailSuppression;

/**
 * Despacha los correos pendientes de las campañas activas respetando el cupo.
 *
 * No envía nada por sí mismo: crea la fila de envío y encola un job por
 * destinatario. Si el cupo se agota, la campaña sigue en `enviando` y el
 * scheduler la retoma al día siguiente.
 */
final class CampaignSender
{
    public function __construct(
        private readonly MailQuota $quota,
        private readonly NewsletterCadence $cadence,
    ) {}

    public function run(): int
    {
        $dispatched = 0;

        $due = EmailCampaign::query()
            ->where('status', CampaignStatus::Programada->value)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->orderBy('id')
            ->get();

        foreach ($due as $campaign) {
            // La newsletter respeta 1 envío por lista al mes: si ya hay una
            // edición este mes, queda programada para el siguiente ciclo.
            if ($this->cadence->blockReason($campaign) !== null) {
                continue;
            }

            $campaign->update(['status' => CampaignStatus::Enviando->value]);
        }

        $available = $this->quota->availableToday();

        $campaigns = EmailCampaign::query()
            ->where('status', CampaignStatus::Enviando->value)
            ->where(function ($query): void {
                $query->whereNull('scheduled_at')
                    ->orWhere('scheduled_at', '<=', now());
            })
            ->orderBy('id')
            ->get();

        foreach ($campaigns as $campaign) {
            if ($available > 0) {
                $count = $this->dispatchFor($campaign, $available);
                $available -= $count;
                $dispatched += $count;
            }

            $this->finishIfDone($campaign);
        }

        return $dispatched;
    }

    private function dispatchFor(EmailCampaign $campaign, int $limit): int
    {
        if ($campaign->email_list_id === null) {
            return 0;
        }

        $alreadySent = EmailSend::query()
            ->where('email_campaign_id', $campaign->id)
            ->pluck('email_contact_id')
            ->filter()
            ->all();

        $suppressed = EmailSuppression::query()->pluck('email')->flip()->all();

        $contacts = EmailContact::query()
            ->where('email_list_id', $campaign->email_list_id)
            ->where('status', ContactStatus::Suscrito->value)
            ->when($alreadySent !== [], fn ($query) => $query->whereNotIn('id', $alreadySent))
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->reject(fn (EmailContact $contact): bool => isset($suppressed[$contact->email]));

        $dispatched = 0;

        foreach ($contacts as $contact) {
            $send = EmailSend::firstOrCreate(
                [
                    'email_campaign_id' => $campaign->id,
                    'email_contact_id' => $contact->id,
                ],
                ['status' => SendStatus::EnCola->value],
            );

            if (! $send->wasRecentlyCreated) {
                continue;
            }

            SendCampaignEmail::dispatch($send->id);
            $dispatched++;
        }

        return $dispatched;
    }

    private function finishIfDone(EmailCampaign $campaign): void
    {
        if ($campaign->email_list_id === null) {
            return;
        }

        $queued = EmailSend::query()
            ->where('email_campaign_id', $campaign->id)
            ->where('status', SendStatus::EnCola->value)
            ->exists();

        if ($queued) {
            return;
        }

        $sentContacts = EmailSend::query()
            ->where('email_campaign_id', $campaign->id)
            ->pluck('email_contact_id')
            ->filter()
            ->all();

        $pending = EmailContact::query()
            ->where('email_list_id', $campaign->email_list_id)
            ->where('status', ContactStatus::Suscrito->value)
            ->when($sentContacts !== [], fn ($query) => $query->whereNotIn('id', $sentContacts))
            ->exists();

        if (! $pending) {
            $campaign->update(['status' => CampaignStatus::Terminada]);
        }
    }
}
