<?php

namespace App\Enums;

enum CampaignStatus: string
{
    case Borrador = 'draft';
    case Programada = 'scheduled';
    case Enviando = 'sending';
    case Pausada = 'paused';
    case Terminada = 'finished';
    case Cancelada = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Programada => 'Programada',
            self::Enviando => 'Enviando',
            self::Pausada => 'Pausada',
            self::Terminada => 'Terminada',
            self::Cancelada => 'Cancelada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Borrador => 'gray',
            self::Programada => 'info',
            self::Enviando => 'warning',
            self::Pausada => 'warning',
            self::Terminada => 'success',
            self::Cancelada => 'danger',
        };
    }

    public function isActive(): bool
    {
        return $this === self::Enviando;
    }
}
