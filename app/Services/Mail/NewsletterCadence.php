<?php

namespace App\Services\Mail;

use App\Enums\CampaignStatus;
use App\Models\EmailCampaign;
use App\Models\EmailList;

/**
 * Límite editorial de la newsletter: un envío por lista al mes.
 *
 * Se evalúa al iniciar una campaña y bloquea una segunda edición mensual del
 * mismo segmento. Una campaña pausada o terminada cuenta como el envío del mes.
 */
final class NewsletterCadence
{
    public function blockReason(EmailCampaign $campaign): ?string
    {
        $campaign->loadMissing('emailList');
        $list = $campaign->emailList;

        if (! $list instanceof EmailList || ! $list->is_newsletter) {
            return null;
        }

        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        $conflict = EmailCampaign::query()
            ->where('email_list_id', $list->id)
            ->whereKeyNot($campaign->getKey())
            ->whereIn('status', [
                CampaignStatus::Programada->value,
                CampaignStatus::Enviando->value,
                CampaignStatus::Pausada->value,
                CampaignStatus::Terminada->value,
            ])
            ->where(function ($query) use ($start, $end): void {
                $query->where(function ($query) use ($start, $end): void {
                    $query->whereNotNull('scheduled_at')->whereBetween('scheduled_at', [$start, $end]);
                })->orWhere(function ($query) use ($start, $end): void {
                    $query->whereNull('scheduled_at')->whereBetween('updated_at', [$start, $end]);
                });
            })
            ->exists();

        if (! $conflict) {
            return null;
        }

        return 'La newsletter «'.$list->name.'» ya tiene un envío en '.$start->format('m/Y')
            .'. El próximo envío se habilita el '.$start->copy()->addMonth()->format('d/m/Y').'.';
    }
}
