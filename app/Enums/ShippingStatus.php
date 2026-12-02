<?php

namespace App\Enums;

enum ShippingStatus: string
{
    case NoAplica = 'no_aplica';
    case PendienteDespacho = 'pendiente_despacho';
    case Cotizado = 'cotizado';
    case Negociable = 'negociable';
    case BeneficioAprobado = 'beneficio_aprobado';
    case BeneficioRechazado = 'beneficio_rechazado';

    public function label(): string
    {
        return match ($this) {
            self::NoAplica => 'Retiro en bodega',
            self::PendienteDespacho => 'Pendiente de despacho',
            self::Cotizado => 'Despacho cotizado',
            self::Negociable => 'Despacho negociable',
            self::BeneficioAprobado => 'Beneficio de despacho aprobado',
            self::BeneficioRechazado => 'Beneficio de despacho rechazado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NoAplica => 'gray',
            self::PendienteDespacho => 'warning',
            self::Cotizado => 'info',
            self::Negociable => 'warning',
            self::BeneficioAprobado => 'success',
            self::BeneficioRechazado => 'danger',
        };
    }

    /**
     * Estados que impiden confirmar la cotización hasta resolver el despacho.
     */
    public function blocksConfirmation(): bool
    {
        return in_array($this, [self::PendienteDespacho, self::Negociable, self::BeneficioRechazado], true);
    }

    public function requiresDirectionApproval(): bool
    {
        return $this === self::Negociable;
    }
}
