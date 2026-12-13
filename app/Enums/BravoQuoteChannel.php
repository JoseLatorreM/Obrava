<?php

namespace App\Enums;

enum BravoQuoteChannel: string
{
    case Email = 'email';
    case Whatsapp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'Correo',
            self::Whatsapp => 'WhatsApp',
        };
    }
}
