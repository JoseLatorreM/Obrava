<?php

namespace App\Console\Commands;

use App\Services\Mail\CampaignSender;
use App\Services\Mail\MailQuota;
use Illuminate\Console\Command;

class SendCampaignsCommand extends Command
{
    protected $signature = 'obrava:send-campaigns
                            {--dry-run : Muestra el cupo disponible sin encolar envíos}';

    protected $description = 'Despacha los correos pendientes de las campañas respetando el cupo diario';

    public function handle(CampaignSender $sender, MailQuota $quota): int
    {
        $available = $quota->availableToday();
        $this->line(sprintf(
            'Cupo: %d/día · enviados hoy: %d · disponibles: %d · mes: %d/%d',
            $quota->dailyLimit(),
            $quota->sentToday(),
            $available,
            $quota->sentThisMonth(),
            $quota->monthlyLimit(),
        ));

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        $dispatched = $sender->run();

        $this->info("Envíos encolados: {$dispatched}");

        return self::SUCCESS;
    }
}
