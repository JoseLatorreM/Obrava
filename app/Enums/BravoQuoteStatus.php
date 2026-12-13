<?php

namespace App\Enums;

enum BravoQuoteStatus: string
{
    case Pendiente = 'pendiente';
    case Enviada = 'enviada';
    case Respondida = 'respondida';
    case Cerrada = 'cerrada';
    case Fallida = 'fallida';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Enviada => 'Enviada',
            self::Respondida => 'Respondida',
            self::Cerrada => 'Cerrada',
            self::Fallida => 'Fallida',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pendiente => 'warning',
            self::Enviada => 'info',
            self::Respondida => 'success',
            self::Cerrada => 'gray',
            self::Fallida => 'danger',
        };
    }
}
