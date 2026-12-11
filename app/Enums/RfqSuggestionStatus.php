<?php

namespace App\Enums;

enum RfqSuggestionStatus: string
{
    case Pendiente = 'pending';
    case Usada = 'used';
    case Descartada = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Usada => 'Usada',
            self::Descartada => 'Descartada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pendiente => 'warning',
            self::Usada => 'success',
            self::Descartada => 'gray',
        };
    }
}
