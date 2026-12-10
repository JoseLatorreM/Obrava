<?php

namespace App\Services\Mail;

use App\Enums\SendStatus;
use App\Models\EmailSend;
use Carbon\CarbonImmutable;

/**
 * Cupo de envío de campañas.
 *
 * El día de Resend es UTC (corta a las 00:00 UTC), pero los timestamps se
 * guardan en la zona de la aplicación: por eso los límites se calculan en UTC
 * y se convierten antes de comparar.
 */
final class MailQuota
{
    public function dailyLimit(): int
    {
        $plan = max(0, (int) config('obrava.mail.plan_daily_limit', 100));
        $reserve = max(0, (int) config('obrava.mail.reserve', 10));
        $configured = max(0, (int) config('obrava.mail.daily_limit', 90));

        return max(0, min($configured, $plan - $reserve));
    }

    public function monthlyLimit(): int
    {
        return max(0, (int) config('obrava.mail.monthly_limit', 2900));
    }

    public function sentToday(): int
    {
        return $this->countSince($this->startOfUtcDay());
    }

    public function sentThisMonth(): int
    {
        return $this->countSince($this->startOfUtcMonth());
    }

    public function availableToday(): int
    {
        return max(0, min(
            $this->dailyLimit() - $this->sentToday(),
            $this->monthlyLimit() - $this->sentThisMonth(),
        ));
    }

    private function countSince(CarbonImmutable $since): int
    {
        return EmailSend::query()
            ->whereIn('status', [
                SendStatus::EnCola->value,
                SendStatus::Enviado->value,
                SendStatus::Entregado->value,
            ])
            ->where('created_at', '>=', $since)
            ->count();
    }

    private function startOfUtcDay(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC')
            ->startOfDay()
            ->setTimezone((string) config('app.timezone', 'America/Santiago'));
    }

    private function startOfUtcMonth(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC')
            ->startOfMonth()
            ->setTimezone((string) config('app.timezone', 'America/Santiago'));
    }
}
