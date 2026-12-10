<?php

namespace App\Enums;

enum SuppressionReason: string
{
    case Baja = 'unsubscribed';
    case ReboteDuro = 'hard_bounce';
    case Queja = 'complaint';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Baja => 'Se dio de baja',
            self::ReboteDuro => 'Rebote duro',
            self::Queja => 'Reportó spam',
            self::Manual => 'Bloqueado manualmente',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Baja => 'info',
            self::ReboteDuro, self::Queja => 'danger',
            self::Manual => 'warning',
        };
    }
}
