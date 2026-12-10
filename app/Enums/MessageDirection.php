<?php

namespace App\Enums;

enum MessageDirection: string
{
    case Entrante = 'inbound';
    case Saliente = 'outbound';

    public function label(): string
    {
        return match ($this) {
            self::Entrante => 'Recibido',
            self::Saliente => 'Enviado',
        };
    }
}
