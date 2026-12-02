<?php

namespace App\Enums;

enum OfferStockStatus: string
{
    case Informado = 'informado';
    case DisponibleCotizar = 'disponible_cotizar';
    case Reservado = 'reservado';
    case Confirmado = 'confirmado';
    case Desconocido = 'desconocido';

    public function label(): string
    {
        return match ($this) {
            self::Informado => 'Informado por proveedor',
            self::DisponibleCotizar => 'Disponible para cotizar',
            self::Reservado => 'Reservado',
            self::Confirmado => 'Confirmado',
            self::Desconocido => 'Desconocido / sin verificar',
        };
    }

    public function isEligibleForAutoQuote(): bool
    {
        return $this !== self::Desconocido;
    }
}
