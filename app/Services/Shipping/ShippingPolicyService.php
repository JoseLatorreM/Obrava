<?php

namespace App\Services\Shipping;

use App\Enums\DeliveryMethod;
use App\Enums\ShippingStatus;
use App\Models\ShippingZone;
use App\Services\Commercial\CommercialParameters;
use App\Services\Commercial\Data\CommercialPolicy;
use Illuminate\Support\Str;

/**
 * Resuelve la condición de despacho de una cotización según la Rev 1.2:
 * el despacho se cobra por defecto y el umbral solo habilita una condición negociable.
 */
class ShippingPolicyService
{
    public function __construct(
        private readonly CommercialParameters $parameters,
    ) {}

    /**
     * @return array{
     *   status: ShippingStatus,
     *   status_code: string,
     *   zone_id: ?int,
     *   zone_code: ?string,
     *   zone_name: ?string,
     *   base_net: int,
     *   threshold_net: ?int,
     *   tariff_net: int,
     *   carrier_cost_net: int,
     *   benefit_net: int,
     *   charged_net: int,
     *   requires_approval: bool,
     *   pending_reason: ?string,
     *   snapshot: array<string, mixed>
     * }
     */
    public function evaluate(
        int $baseNet,
        DeliveryMethod $deliveryMethod,
        ?string $region,
        ?string $commune,
    ): array {
        if ($deliveryMethod === DeliveryMethod::Retiro) {
            return $this->result(
                status: ShippingStatus::NoAplica,
                baseNet: $baseNet,
                region: $region,
                commune: $commune,
            );
        }

        $regionKey = $this->normalizeRegion($region);
        $communeKey = $this->normalize($commune);
        $policy = $this->parameters->policy();

        if ($regionKey === '') {
            return $this->pending($baseNet, $region, $commune, 'Falta la región de entrega.');
        }

        if ($regionKey === 'RM' && $communeKey === '') {
            return $this->pending($baseNet, $region, $commune, 'Falta la comuna de entrega para determinar la zona RM.');
        }

        $zone = $this->resolveZone($regionKey, $commune);

        if (! $zone) {
            return $this->pending($baseNet, $region, $commune, 'No hay una zona de despacho configurada para la entrega.');
        }

        if (! $zone->is_covered) {
            return $this->pending(
                $baseNet,
                $region,
                $commune,
                "Cobertura no confirmada para la zona {$zone->name}.",
                $zone,
            );
        }

        if ($zone->requires_quote) {
            return $this->pending(
                $baseNet,
                $region,
                $commune,
                "La zona {$zone->name} requiere cotización logística manual.",
                $zone,
            );
        }

        if (! $zone->hasTariff()) {
            return $this->pending(
                $baseNet,
                $region,
                $commune,
                "La tarifa de despacho de {$zone->name} no está configurada.",
                $zone,
            );
        }

        if (! $zone->hasCarrierCost()) {
            return $this->pending(
                $baseNet,
                $region,
                $commune,
                "El costo logístico de {$zone->name} no está configurado.",
                $zone,
            );
        }

        $threshold = $this->effectiveThreshold($zone, $policy);

        $status = $threshold !== null
            && $this->exceedsThreshold($baseNet, $threshold, $policy->shippingThresholdComparison)
            ? ShippingStatus::Negociable
            : ShippingStatus::Cotizado;

        return $this->result(
            status: $status,
            baseNet: $baseNet,
            region: $region,
            commune: $commune,
            zone: $zone,
        );
    }

    /**
     * Aplica un beneficio de despacho sobre una evaluación ya resuelta.
     *
     * @param  array<string, mixed>  $evaluation
     * @return array<string, mixed>
     */
    public function withBenefit(array $evaluation, int $benefitNet): array
    {
        $tariff = (int) ($evaluation['tariff_net'] ?? 0);
        $benefit = max(0, min($benefitNet, $tariff));

        $evaluation['benefit_net'] = $benefit;
        $evaluation['charged_net'] = max(0, $tariff - $benefit);
        $evaluation['requires_approval'] = $evaluation['status'] === ShippingStatus::Negociable;
        $evaluation['snapshot'] = array_merge((array) ($evaluation['snapshot'] ?? []), [
            'benefit_net' => $benefit,
            'charged_net' => $evaluation['charged_net'],
            'simulated_at' => now()->toIso8601String(),
        ]);

        return $evaluation;
    }

    public function normalizeRegion(?string $region): string
    {
        $value = $this->normalize($region);

        return match ($value) {
            'RM', 'REGION METROPOLITANA', 'METROPOLITANA', 'REGION METROPOLITANA DE SANTIAGO' => 'RM',
            default => $value,
        };
    }

    private function resolveZone(string $regionKey, ?string $commune): ?ShippingZone
    {
        $zones = ShippingZone::query()->active()->orderBy('sort_order')->get();

        if ($regionKey === 'RM') {
            $extended = $zones->first(fn (ShippingZone $zone): bool => $zone->code === ShippingZone::CODE_RM_EXTENDED
                && $zone->matchesCommune($commune));

            if ($extended) {
                return $extended;
            }

            return $zones->first(fn (ShippingZone $zone): bool => $zone->code === ShippingZone::CODE_RM_STANDARD
                && $zone->matchesRegion($regionKey));
        }

        return $zones->first(fn (ShippingZone $zone): bool => $zone->code === ShippingZone::CODE_REST
            && $zone->region !== null
            && $zone->matchesRegion($regionKey))
            ?? $zones->first(fn (ShippingZone $zone): bool => $zone->code === ShippingZone::CODE_REST
                && ($zone->region === null || trim((string) $zone->region) === ''));
    }

    /**
     * @return array<string, mixed>
     */
    private function pending(int $baseNet, ?string $region, ?string $commune, string $reason, ?ShippingZone $zone = null): array
    {
        return $this->result(
            status: ShippingStatus::PendienteDespacho,
            baseNet: $baseNet,
            region: $region,
            commune: $commune,
            zone: $zone,
            pendingReason: $reason,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function result(
        ShippingStatus $status,
        int $baseNet,
        ?string $region,
        ?string $commune,
        ?ShippingZone $zone = null,
        ?string $pendingReason = null,
    ): array {
        $tariff = (int) ($zone?->tariff_net ?? 0);
        $carrierCost = (int) ($zone?->cost_net ?? 0);
        $policy = $this->parameters->policy();
        $threshold = $this->effectiveThreshold($zone, $policy);
        $isChargeable = ! in_array($status, [ShippingStatus::NoAplica, ShippingStatus::PendienteDespacho], true);
        $chargedNet = $isChargeable ? $tariff : 0;
        $carrierCostNet = $isChargeable ? $carrierCost : 0;

        return [
            'status' => $status,
            'status_code' => $status->code(),
            'zone_id' => $zone?->id,
            'zone_code' => $zone?->code,
            'zone_name' => $zone?->name,
            'base_net' => $baseNet,
            'threshold_net' => $threshold,
            'tariff_net' => $tariff,
            'carrier_cost_net' => $carrierCostNet,
            'benefit_net' => 0,
            'charged_net' => $chargedNet,
            'requires_approval' => $status->requiresDirectionApproval(),
            'pending_reason' => $pendingReason,
            'snapshot' => [
                'legacy' => false,
                'policy_revision' => $policy->shippingRevision,
                'policy_version' => $policy->version,
                'policy_sequence' => $policy->policyVersion,
                'evaluated_at' => now()->toIso8601String(),
                'status' => $status->value,
                'status_code' => $status->code(),
                'zone_code' => $zone?->code,
                'zone_name' => $zone?->name,
                'region' => $region,
                'commune' => $commune,
                'base_net' => $baseNet,
                'threshold_net' => $threshold,
                'threshold_basis' => $policy->shippingThresholdBasis,
                'comparison' => $policy->shippingThresholdComparison,
                'negotiable_only_over_threshold' => $policy->shippingNegotiableOnlyOverThreshold,
                'requires_direction_approval' => $policy->shippingRequiresDirectionApproval,
                'automatic_free_shipping' => $policy->shippingAutomaticFreeShipping,
                'tariff_net' => $tariff,
                'carrier_cost_net' => $carrierCostNet,
                'benefit_net' => 0,
                'charged_net' => $chargedNet,
                'pending_reason' => $pendingReason,
            ],
        ];
    }

    /**
     * El umbral publicado en TEC02 es el respaldo si la zona administrativa aún no lo tiene.
     */
    private function effectiveThreshold(?ShippingZone $zone, CommercialPolicy $policy): ?int
    {
        if (! $zone) {
            return null;
        }

        // Un umbral $0 no puede omitir el control Rev 1.2; se usa el publicado.
        if ($zone->threshold_net !== null && $zone->threshold_net > 0) {
            return (int) $zone->threshold_net;
        }

        return isset($policy->shippingZones[$zone->code])
            ? $policy->shippingZones[$zone->code]['threshold_net']
            : null;
    }

    private function normalize(?string $value): string
    {
        return Str::upper(Str::ascii(trim((string) $value)));
    }

    private function exceedsThreshold(int $baseNet, int $thresholdNet, string $comparison): bool
    {
        return $comparison === '>=' ? $baseNet >= $thresholdNet : $baseNet > $thresholdNet;
    }
}
