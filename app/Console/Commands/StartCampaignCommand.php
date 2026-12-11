<?php

namespace App\Console\Commands;

use App\Enums\CampaignStatus;
use App\Enums\ContactStatus;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Services\Mail\NewsletterCadence;
use Illuminate\Console\Command;

class StartCampaignCommand extends Command
{
    protected $signature = 'obrava:campaign-start
                            {campaign : ID de la campaña que se quiere empezar a enviar}';

    protected $description = 'Pone una campaña en estado enviando para que el scheduler la despache';

    public function handle(NewsletterCadence $cadence): int
    {
        $campaign = EmailCampaign::find((int) $this->argument('campaign'));

        if ($campaign === null) {
            $this->error('No existe la campaña indicada.');

            return self::FAILURE;
        }

        if (in_array($campaign->status, [CampaignStatus::Enviando, CampaignStatus::Terminada], true)) {
            $this->warn("La campaña ya está en estado {$campaign->status->label()}.");

            return self::SUCCESS;
        }

        $blocked = $cadence->blockReason($campaign);

        if ($blocked !== null) {
            $this->error($blocked);

            return self::FAILURE;
        }

        $recipients = $campaign->email_list_id === null
            ? 0
            : EmailContact::query()
                ->where('email_list_id', $campaign->email_list_id)
                ->where('status', ContactStatus::Suscrito->value)
                ->count();

        $scheduled = $campaign->scheduled_at !== null && $campaign->scheduled_at->isFuture();

        $campaign->update([
            'status' => $scheduled
                ? CampaignStatus::Programada->value
                : CampaignStatus::Enviando->value,
            'total_recipients' => $recipients,
        ]);

        if ($scheduled) {
            $this->info("Campaña #{$campaign->id} programada para {$campaign->scheduled_at->format('d/m/Y H:i')} con {$recipients} destinatarios.");

            return self::SUCCESS;
        }

        $this->info("Campaña #{$campaign->id} en envío con {$recipients} destinatarios elegibles.");
        $this->line('El scheduler la despacha cada 5 minutos. Para forzarlo ahora: php artisan obrava:send-campaigns');

        return self::SUCCESS;
    }
}
