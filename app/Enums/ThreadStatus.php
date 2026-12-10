<?php

namespace App\Enums;

enum ThreadStatus: string
{
    case Abierto = 'open';
    case Cerrado = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Abierto => 'Abierta',
            self::Cerrado => 'Cerrada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Abierto => 'warning',
            self::Cerrado => 'gray',
        };
    }
}
