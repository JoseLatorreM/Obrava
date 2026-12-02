<?php

namespace App\Services\Shipping;

use App\Enums\DeliveryMethod;
use App\Enums\ShippingStatus;
use App\Models\Quote;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Commercial\CommercialParameters;
use App\Settings\SiteSettings;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Aprobación de despacho negociable y simulación de beneficios (Rev 1.2).
 * Solo Dirección/Admin puede aprobar; nunca se salta la contribución mínima.
 */
class ShippingApprovalService
{
    public function __construct(
        private readonly CommercialParameters $parameters,
        private readonly SiteSettings $settings,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return array{ok: bool, message: ?string}
     */
    public function confirmable(Quote $quote): array
    {
        if ($quote->delivery_method === DeliveryMethod::Retiro) {
            return ['ok' => true, 'message' => null];
        }

        $status = $quote->shipping_status;

        if ($status === null) {
            return ['ok' => true, 'message' => null];
        }

        if ($status === ShippingStatus::PendienteDespacho) {
            return [
                'ok' => false,
                'message' => 'El despacho está pendiente de cotización: valida cobertura, tarifa y costo antes de confirmar.',
            ];
        }

        if ($status->blocksConfirmation()) {
            return [
                'ok' => false,
                'message' => 'El despacho está en condición negociable y requiere aprobación de Dirección antes de confirmar.',
            ];
        }

        if ($this->isLegacy($quote)) {
            return ['ok' => true, 'message' => null];
        }

        $simulation = $this->simulate($quote, (int) $quote->shipping_benefit_net);

        if (! $simulation['meets_minimum']) {
            $policy = $this->parameters->policy();

            return [
                'ok' => false,
                'message' => sprintf(
                    'La contribución con el despacho actual es $%s (%s%%), bajo el mínimo de $%s / %s%%.',
                    number_format($simulation['contribution_net'], 0, ',', '.'),
                    number_format($simulation['contribution_percent'], 1, ',', '.'),
                    number_format($policy->minContributionAmount, 0, ',', '.'),
                    number_format($policy->minContributionPercent, 1, ',', '.'),
                ),
            ];
        }

        return ['ok' => true, 'message' => null];
    }

    /**
     * @return array{
     *   benefit_net: int,
     *   charged_net: int,
     *   net_revenue: int,
     *   contribution_net: int,
     *   contribution_percent: float,
     *   meets_minimum: bool
     * }
     */
    public function simulate(Quote $quote, int $benefitNet): array
    {
        $tariff = max(0, (int) $quote->shipping_tariff_net);
        $benefit = max(0, min($benefitNet, $tariff));
        $charged = max(0, $tariff - $benefit);

        $netProducts = max(0, (int) $quote->items()->sum('line_net_total') - (int) $quote->discounts_net);
        $netRevenue = $netProducts + $charged;

        $variableCosts = (int) $quote->internal_variable_costs;
        $merchandiseCost = (int) $quote->internal_cost_net;

        $contribution = $netRevenue - $merchandiseCost - $variableCosts;
        $percent = $netRevenue > 0 ? round(($contribution / $netRevenue) * 100, 2) : 0.0;
        $policy = $this->parameters->policy();

        $meetsMinimum = $contribution > 0
            && $contribution >= $policy->minContributionAmount
            && $percent >= $policy->minContributionPercent;

        return [
            'benefit_net' => $benefit,
            'charged_net' => $charged,
            'net_revenue' => $netRevenue,
            'contribution_net' => $contribution,
            'contribution_percent' => $percent,
            'meets_minimum' => $meetsMinimum,
        ];
    }

    /**
     * @return array{quote: Quote, simulation: array<string, mixed>}
     */
    public function approve(Quote $quote, User $actor, int $benefitNet, ?string $notes = null): array
    {
        if (! $actor->isAdmin()) {
            throw new DomainException('Solo Dirección/Admin puede aprobar condiciones de despacho.');
        }

        if ($quote->delivery_method === DeliveryMethod::Retiro) {
            throw new DomainException('Las cotizaciones con retiro en bodega no requieren aprobación de despacho.');
        }

        if (! in_array($quote->shipping_status, [ShippingStatus::Negociable, ShippingStatus::BeneficioRechazado, ShippingStatus::BeneficioAprobado], true)) {
            throw new DomainException('Esta cotización no está en una condición de despacho que requiera aprobación.');
        }

        if ((int) $quote->shipping_tariff_net <= 0) {
            throw new DomainException('La cotización no tiene una tarifa de despacho configurada.');
        }

        $simulation = $this->simulate($quote, $benefitNet);

        if (! $simulation['meets_minimum']) {
            throw new DomainException(sprintf(
                'No se puede aprobar: la contribución resultante es $%s (%s%%), bajo el mínimo de $%s / %s%%.',
                number_format($simulation['contribution_net'], 0, ',', '.'),
                number_format($simulation['contribution_percent'], 1, ',', '.'),
                number_format($this->parameters->policy()->minContributionAmount, 0, ',', '.'),
                number_format($this->parameters->policy()->minContributionPercent, 1, ',', '.'),
            ));
        }

        DB::transaction(function () use ($quote, $actor, $simulation, $notes): void {
            $snapshot = (array) ($quote->shipping_snapshot ?? []);
            $snapshot['approval'] = [
                'approved_by' => $actor->id,
                'approved_by_name' => $actor->name,
                'approved_at' => now()->toIso8601String(),
                'benefit_net' => $simulation['benefit_net'],
                'charged_net' => $simulation['charged_net'],
                'contribution_net' => $simulation['contribution_net'],
                'contribution_percent' => $simulation['contribution_percent'],
                'notes' => $notes,
            ];

            $quote->update([
                'shipping_benefit_net' => $simulation['benefit_net'],
                'shipping_cost' => $simulation['charged_net'],
                'shipping_status' => ShippingStatus::BeneficioAprobado,
                'shipping_approved_by' => $actor->id,
                'shipping_approved_at' => now(),
                'shipping_approval_notes' => $notes,
                'shipping_snapshot' => $snapshot,
                'internal_contribution_net' => $simulation['contribution_net'],
                'internal_contribution_percent' => $simulation['contribution_percent'],
            ]);

            $quote->recalculateTotals($this->settings->tax_rate);

            $this->audit->log(
                eventType: 'quote.shipping_approved',
                auditable: $quote,
                after: [
                    'benefit_net' => $simulation['benefit_net'],
                    'charged_net' => $simulation['charged_net'],
                    'contribution_net' => $simulation['contribution_net'],
                    'contribution_percent' => $simulation['contribution_percent'],
                ],
                reason: $notes,
                companyId: $quote->company_id,
                actorId: $actor->id,
            );
        });

        return [
            'quote' => $quote->fresh(),
            'simulation' => $simulation,
        ];
    }

    /**
     * Resuelve manualmente un despacho pendiente (resto, servicio especial o datos faltantes).
     */
    public function resolve(
        Quote $quote,
        User $actor,
        string $zoneName,
        int $tariffNet,
        int $costNet,
        ?int $thresholdNet = null,
        ?string $notes = null,
    ): void {
        if (! $actor->isAdmin()) {
            throw new DomainException('Solo Dirección/Admin puede resolver la cotización de despacho.');
        }

        if ($quote->delivery_method === DeliveryMethod::Retiro) {
            throw new DomainException('Las cotizaciones con retiro en bodega no requieren cotización de despacho.');
        }

        if ($quote->shipping_status !== ShippingStatus::PendienteDespacho) {
            throw new DomainException('Esta cotización ya tiene una condición de despacho resuelta.');
        }

        if ($tariffNet <= 0 || $costNet <= 0) {
            throw new DomainException('La tarifa y el costo logístico deben ser mayores a $0.');
        }

        DB::transaction(function () use ($quote, $actor, $zoneName, $tariffNet, $costNet, $thresholdNet, $notes): void {
            $netProducts = max(0, (int) $quote->items()->sum('line_net_total') - (int) $quote->discounts_net);
            $status = $thresholdNet !== null && $netProducts > $thresholdNet
                ? ShippingStatus::Negociable
                : ShippingStatus::Cotizado;

            $snapshot = (array) ($quote->shipping_snapshot ?? []);
            $snapshot['legacy'] = false;
            $snapshot['policy_revision'] = $this->parameters->revision();
            $snapshot['manual_resolution'] = [
                'resolved_by' => $actor->id,
                'resolved_by_name' => $actor->name,
                'resolved_at' => now()->toIso8601String(),
                'zone_name' => $zoneName,
                'tariff_net' => $tariffNet,
                'cost_net' => $costNet,
                'threshold_net' => $thresholdNet,
                'notes' => $notes,
            ];

            $quote->update([
                'shipping_zone_name' => $zoneName,
                'shipping_status' => $status,
                'shipping_tariff_net' => $tariffNet,
                'shipping_benefit_net' => 0,
                'shipping_cost_net' => $costNet,
                'shipping_cost' => $tariffNet,
                'internal_variable_costs' => (int) $quote->internal_variable_costs + $costNet,
                'shipping_approval_notes' => $notes,
                'shipping_snapshot' => $snapshot,
            ]);

            $simulation = $this->simulate($quote->fresh(), 0);
            $quote->update([
                'internal_contribution_net' => $simulation['contribution_net'],
                'internal_contribution_percent' => $simulation['contribution_percent'],
            ]);

            $quote->recalculateTotals($this->settings->tax_rate);

            $this->audit->log(
                eventType: 'quote.shipping_resolved',
                auditable: $quote,
                after: [
                    'zone_name' => $zoneName,
                    'tariff_net' => $tariffNet,
                    'cost_net' => $costNet,
                    'status' => $status->value,
                ],
                reason: $notes,
                companyId: $quote->company_id,
                actorId: $actor->id,
            );
        });
    }

    public function reject(Quote $quote, User $actor, string $reason): void
    {
        if (! $actor->isAdmin()) {
            throw new DomainException('Solo Dirección/Admin puede rechazar condiciones de despacho.');
        }

        if (! in_array($quote->shipping_status, [ShippingStatus::Negociable, ShippingStatus::BeneficioRechazado], true)) {
            throw new DomainException('Esta cotización no tiene una condición de despacho pendiente de rechazo.');
        }

        DB::transaction(function () use ($quote, $actor, $reason): void {
            $snapshot = (array) ($quote->shipping_snapshot ?? []);
            $snapshot['rejection'] = [
                'rejected_by' => $actor->id,
                'rejected_by_name' => $actor->name,
                'rejected_at' => now()->toIso8601String(),
                'reason' => $reason,
            ];

            $tariff = max(0, (int) $quote->shipping_tariff_net);
            $simulation = $this->simulate($quote, 0);

            $quote->update([
                'shipping_benefit_net' => 0,
                'shipping_cost' => $tariff,
                'shipping_status' => ShippingStatus::BeneficioRechazado,
                'shipping_approved_by' => $actor->id,
                'shipping_approved_at' => now(),
                'shipping_approval_notes' => $reason,
                'shipping_snapshot' => $snapshot,
                'internal_contribution_net' => $simulation['contribution_net'],
                'internal_contribution_percent' => $simulation['contribution_percent'],
            ]);

            $quote->recalculateTotals($this->settings->tax_rate);

            $this->audit->log(
                eventType: 'quote.shipping_rejected',
                auditable: $quote,
                reason: $reason,
                companyId: $quote->company_id,
                actorId: $actor->id,
            );
        });
    }

    private function isLegacy(Quote $quote): bool
    {
        return (bool) (($quote->shipping_snapshot ?? [])['legacy'] ?? false);
    }
}
