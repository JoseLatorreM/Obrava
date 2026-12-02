<?php

namespace App\Enums;

enum DeliveryMethod: string
{
    case Retiro = 'retiro';
    case Despacho = 'despacho';

    public function label(): string
    {
        return match ($this) {
            self::Retiro => 'Retiro en bodega',
            self::Despacho => 'Despacho a coordinar',
        };
    }
}
