<?php

namespace App\Enums;

/**
 * Resultado de la evaluación comercial de un pedido (TEC02 Rev. 1.1 incremental).
 * El orden de los casos refleja la prioridad de la especificación.
 */
enum PricingDecision: string
{
    case PendienteDatos = 'PENDIENTE_DATOS';
    case BloqueadoDatos = 'BLOQUEADO_DATOS';
    case BloqueadoContribucion = 'BLOQUEADO_CONTRIBUCION';
    case RevisionLineaNegativa = 'REVISION_LINEA_NEGATIVA';
    case CumpleObjetivo = 'CUMPLE_OBJETIVO';
    case RevisionDireccion = 'REVISION_DIRECCION';
    case RevisionEstrategica = 'REVISION_ESTRATEGICA';
    case RevisionBajoMargen = 'REVISION_BAJO_MARGEN';
    case RevisionExcepcion = 'REVISION_EXCEPCION';

    public function label(): string
    {
        return match ($this) {
            self::PendienteDatos => 'Pendiente de datos',
            self::BloqueadoDatos => 'Bloqueado por datos',
            self::BloqueadoContribucion => 'Bloqueado por contribución',
            self::RevisionLineaNegativa => 'Revisión de línea negativa',
            self::CumpleObjetivo => 'Cumple objetivo',
            self::RevisionDireccion => 'Revisión de Dirección',
            self::RevisionEstrategica => 'Revisión estratégica',
            self::RevisionBajoMargen => 'Revisión bajo margen',
            self::RevisionExcepcion => 'Revisión de excepción',
        };
    }

    public function blocksAutoIssue(): bool
    {
        return $this !== self::CumpleObjetivo;
    }

    public function requiresApproval(): bool
    {
        return in_array($this, [
            self::RevisionLineaNegativa,
            self::RevisionDireccion,
            self::RevisionEstrategica,
            self::RevisionBajoMargen,
            self::RevisionExcepcion,
        ], true);
    }

    public function requiresDownPayment(): bool
    {
        return in_array($this, [
            self::RevisionEstrategica,
            self::RevisionBajoMargen,
            self::RevisionExcepcion,
        ], true);
    }

    public function requiresRiskValidation(): bool
    {
        return $this->requiresDownPayment();
    }

    public function requiresCostValidation(): bool
    {
        return $this->requiresDownPayment();
    }

    public function tone(): string
    {
        return match ($this) {
            self::CumpleObjetivo => 'success',
            self::RevisionDireccion, self::RevisionEstrategica, self::RevisionBajoMargen, self::RevisionExcepcion => 'warning',
            self::RevisionLineaNegativa, self::BloqueadoContribucion => 'danger',
            default => 'gray',
        };
    }

    /**
     * Resuelve el estado respetando la prioridad de la especificación:
     * datos -> contribución mínima -> línea negativa -> tramo de margen.
     */
    public static function fromFinancials(
        bool $dataInvalid,
        bool $dataPending,
        int $contributionNet,
        float $marginPercent,
        bool $hasNegativeLine,
        int $minContributionAmount,
        float $targetMarginPercent,
        float $strategicReviewBelowPercent,
        float $lowMarginReviewBelowPercent,
        float $exceptionReviewBelowPercent,
    ): self {
        if ($dataInvalid) {
            return self::BloqueadoDatos;
        }

        if ($dataPending) {
            return self::PendienteDatos;
        }

        if ($contributionNet < $minContributionAmount) {
            return self::BloqueadoContribucion;
        }

        if ($hasNegativeLine) {
            return self::RevisionLineaNegativa;
        }

        return match (true) {
            $marginPercent >= $targetMarginPercent => self::CumpleObjetivo,
            $marginPercent >= $strategicReviewBelowPercent => self::RevisionDireccion,
            $marginPercent >= $lowMarginReviewBelowPercent => self::RevisionEstrategica,
            $marginPercent >= $exceptionReviewBelowPercent => self::RevisionBajoMargen,
            default => self::RevisionExcepcion,
        };
    }
}
