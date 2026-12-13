<?php

namespace App\Services\BravoQuote;

use App\Enums\BravoQuoteStatus;
use App\Models\BravoQuote;
use Carbon\CarbonInterface;

/**
 * Marca como respondidas las cotizaciones BRAVO cuando llega un correo del
 * mismo contacto. No borra ni modifica la conversación de la bandeja.
 */
final class BravoQuoteResponseService
{
    public function markResponded(string $email, ?CarbonInterface $receivedAt = null): int
    {
        $email = mb_strtolower(trim($email));

        if ($email === '' || preg_match('/(mailer-daemon|postmaster|no-?reply)/i', $email) === 1) {
            return 0;
        }

        return BravoQuote::query()
            ->where('contact_email', $email)
            ->whereIn('status', [BravoQuoteStatus::Enviada->value, BravoQuoteStatus::Pendiente->value])
            ->whereNull('responded_at')
            ->whereNotNull('sent_at')
            ->where('sent_at', '>=', now()->subDays(90))
            ->where('sent_at', '<=', $receivedAt ?? now())
            ->update([
                'status' => BravoQuoteStatus::Respondida,
                'responded_at' => $receivedAt ?? now(),
                'next_follow_up_at' => null,
                'updated_at' => now(),
            ]);
    }
}
