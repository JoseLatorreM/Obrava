<?php

namespace App\Console\Commands;

use App\Models\CompanyRegistrationDraft;
use App\Models\WhatsAppConversation;
use Illuminate\Console\Command;

class PruneWhatsAppCommand extends Command
{
    protected $signature = 'obrava:prune-whatsapp';

    protected $description = 'Elimina conversaciones de WhatsApp vencidas y expira borradores de registro antiguos.';

    public function handle(): int
    {
        $retentionDays = max(1, (int) config('obrava.whatsapp.conversation_retention_days', 90));
        $cutoff = now()->subDays($retentionDays);

        $conversations = WhatsAppConversation::where(function ($query) use ($cutoff): void {
            $query->where('last_message_at', '<', $cutoff)
                ->orWhere(function ($query) use ($cutoff): void {
                    $query->whereNull('last_message_at')->where('created_at', '<', $cutoff);
                });
        })->delete();

        $drafts = CompanyRegistrationDraft::whereIn('status', [
            CompanyRegistrationDraft::STATUS_PENDING,
            CompanyRegistrationDraft::STATUS_READY,
        ])->where('expires_at', '<', now())->update(['status' => CompanyRegistrationDraft::STATUS_EXPIRED]);

        $this->info("Conversaciones eliminadas: {$conversations}. Borradores expirados: {$drafts}.");

        return self::SUCCESS;
    }
}
