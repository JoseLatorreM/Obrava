<?php

namespace App\Enums;

enum TaxonomyProposalStatus: string
{
    case Pendiente = 'pending';
    case Aprobada = 'approved';
    case Rechazada = 'rejected';
    case Aplicada = 'applied';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Aprobada => 'Aprobada',
            self::Rechazada => 'Rechazada',
            self::Aplicada => 'Aplicada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pendiente => 'warning',
            self::Aprobada => 'info',
            self::Rechazada => 'danger',
            self::Aplicada => 'success',
        };
    }
}
