<?php

namespace App\Enums;

enum ContactStatus: string
{
    case Pendiente = 'pending';
    case Suscrito = 'subscribed';
    case Baja = 'unsubscribed';
    case Rebotado = 'bounced';
    case Queja = 'complained';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente de confirmar',
            self::Suscrito => 'Suscrito',
            self::Baja => 'Dado de baja',
            self::Rebotado => 'Rebotado',
            self::Queja => 'Reportado como spam',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pendiente => 'warning',
            self::Suscrito => 'success',
            self::Baja => 'gray',
            self::Rebotado, self::Queja => 'danger',
        };
    }

    public function canReceive(): bool
    {
        return $this === self::Suscrito;
    }
}
