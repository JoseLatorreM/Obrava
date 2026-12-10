<?php

namespace App\Enums;

enum SendStatus: string
{
    case EnCola = 'queued';
    case Enviado = 'sent';
    case Entregado = 'delivered';
    case Rebotado = 'bounced';
    case Queja = 'complained';
    case Fallido = 'failed';
    case Omitido = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::EnCola => 'En cola',
            self::Enviado => 'Enviado',
            self::Entregado => 'Entregado',
            self::Rebotado => 'Rebotado',
            self::Queja => 'Queja',
            self::Fallido => 'Fallido',
            self::Omitido => 'Omitido',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::EnCola, self::Omitido => 'gray',
            self::Enviado => 'info',
            self::Entregado => 'success',
            self::Rebotado, self::Queja, self::Fallido => 'danger',
        };
    }

    public function countsAsSent(): bool
    {
        return in_array($this, [self::Enviado, self::Entregado], true);
    }
}
