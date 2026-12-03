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
    case RevisionRentabilidad = 'revision_rentabilidad';

    public function label(): string
    {
        return match ($this) {
            self::NoAplica => 'No aplica',
            self::PendienteDespacho => 'Pendiente de despacho',
            self::Cotizado => 'Cobrado no negociable',
            self::Negociable => 'Cobrado negociable',
            self::BeneficioAprobado => 'Beneficio autorizado',
            self::BeneficioRechazado => 'Beneficio rechazado',
            self::RevisionRentabilidad => 'Revisión de rentabilidad',
        };
    }

    /**
     * Código de estado esperado por TEC03 Rev. 1.2.
     */
    public function code(): string
    {
        return match ($this) {
            self::NoAplica => 'NO_APLICA',
            self::PendienteDespacho => 'PENDIENTE_DESPACHO',
            self::Cotizado => 'COBRADO_NO_NEGOCIABLE',
            self::Negociable => 'COBRADO_NEGOCIABLE',
            self::BeneficioAprobado => 'BENEFICIO_AUTORIZADO',
            self::BeneficioRechazado => 'BENEFICIO_RECHAZADO',
            self::RevisionRentabilidad => 'REVISION_RENTABILIDAD',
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
            self::RevisionRentabilidad => 'danger',
        };
    }

    /**
     * Estados que impiden confirmar la cotización hasta resolver el despacho.
     */
    public function blocksConfirmation(): bool
    {
        return in_array($this, [
            self::PendienteDespacho,
            self::Negociable,
            self::BeneficioRechazado,
            self::RevisionRentabilidad,
        ], true);
    }

    public function requiresDirectionApproval(): bool
    {
        return $this === self::Negociable;
    }

    public function requiresProfitabilityReview(): bool
    {
        return $this === self::RevisionRentabilidad;
    }
}
