<?php

namespace App\Services;

use App\Enums\PricingDecision;
use App\Models\Company;
use App\Models\PriceRule;
use App\Models\Product;
use App\Models\SupplierOffer;
use App\Services\Commercial\CommercialParameters;
use App\Settings\SiteSettings;

class PricingEngine
{
    public function __construct(
        private readonly CommercialParameters $parameters,
        private readonly SiteSettings $settings,
    ) {}

    /**
     * Resolves the highest-precedence active PriceRule:
     * company_product -> product -> category_supplier -> category -> supplier -> global.
     */
    public function resolveRule(?Product $product = null, ?SupplierOffer $offer = null, ?Company $company = null, int $quantity = 1): ?PriceRule
    {
        $rules = PriceRule::query()
            ->where('is_active', true)
            ->where('min_qty', '<=', max(1, $quantity))
            ->get()
            ->filter(fn (PriceRule $rule): bool => $rule->isCurrentlyValid())
            ->filter(function (PriceRule $rule) use ($product, $offer, $company): bool {
                return match ($rule->scope_type) {
                    'company_product' => $company && $product && $rule->company_id === $company->id && $rule->product_id === $product->id,
                    'product' => $product && $rule->product_id === $product->id,
                    'category_supplier' => $product && $offer && $rule->category_id === $product->category_id && $rule->supplier_id === $offer->supplier_id,
                    'category' => $product && $rule->category_id === $product->category_id,
                    'supplier' => $offer && $rule->supplier_id === $offer->supplier_id,
                    'global' => true,
                    default => false,
                };
            })
            ->sortBy(fn (PriceRule $rule): array => [$rule->scopeRank(), $rule->priority, -$rule->version]);

        return $rules->first();
    }

    /**
     * Formula: P = C / (1 - m). Never confuses margin with markup.
     * Discount is applied BEFORE validating minimum order and contribution.
     *
     * @return array{
     *   unit_cost_net: int,
     *   target_margin_percent: float,
     *   discount_percent: float,
     *   unit_net_before_discount: int,
     *   unit_net_price: int,
     *   line_net_total: int,
     *   line_cost_net: int,
     *   realized_margin_percent: float,
     *   rule_id: ?int,
     *   rule_version: int,
     *   policy_version: string
     * }
     */
    public function calculateLine(
        int $unitCostNet,
        int $quantity = 1,
        ?Product $product = null,
        ?SupplierOffer $offer = null,
        ?Company $company = null,
        ?float $overrideMarginPercent = null,
        ?float $overrideDiscountPercent = null,
    ): array {
        $policy = $this->parameters->policy();
        $rule = $this->resolveRule($product, $offer, $company, $quantity);

        $marginPercent = $overrideMarginPercent ?? ($rule?->target_margin_percent ?? $policy->targetMarginPercent);
        $marginFraction = max(0.0, min(0.95, $marginPercent / 100));

        $unitNetBeforeDiscount = $unitCostNet > 0
            ? (int) round($unitCostNet / (1 - $marginFraction))
            : 0;

        $discountPercent = $overrideDiscountPercent ?? ($rule?->discount_percent ?? 0.0);
        $discountFraction = max(0.0, min(0.90, $discountPercent / 100));

        $unitNetPrice = (int) round($unitNetBeforeDiscount * (1 - $discountFraction));
        $qty = max(1, $quantity);
        $lineNetTotal = $unitNetPrice * $qty;
        $lineCostNet = $unitCostNet * $qty;

        $realizedMargin = $lineNetTotal > 0
            ? round((($lineNetTotal - $lineCostNet) / $lineNetTotal) * 100, 2)
            : 0.0;

        return [
            'unit_cost_net' => $unitCostNet,
            'target_margin_percent' => round($marginPercent, 2),
            'discount_percent' => round($discountPercent, 2),
            'unit_net_before_discount' => $unitNetBeforeDiscount,
            'unit_net_price' => $unitNetPrice,
            'line_net_total' => $lineNetTotal,
            'line_cost_net' => $lineCostNet,
            'realized_margin_percent' => $realizedMargin,
            'rule_id' => $rule?->id,
            'rule_version' => $rule?->version ?? $policy->policyVersion,
            'policy_version' => $policy->version,
        ];
    }

    /**
     * Evalúa rentabilidad, mínimo comercial y decisión del pedido (Rev. 1.1 incremental).
     * R = venta neta + despacho facturado; K = R − adquisición − costos directos; M = K/R.
     * Shipping is resolved externally by ShippingPolicyService; IVA is never revenue.
     *
     * @param  array<int, array{
     *   line_net_total: int,
     *   line_cost_net: int,
     *   direct_costs_net?: int,
     *   partner_cost_net?: int,
     *   payment_fee_net?: int
     * }>  $lines
     * @return array{
     *   net_products: int,
     *   net_merchandise_cost: int,
     *   shipping_charged_net: int,
     *   variable_costs_net: int,
     *   net_revenue: int,
     *   tax_rate: int,
     *   tax_amount: int,
     *   total_gross: int,
     *   gross_margin_percent: float,
     *   contribution_net: int,
     *   contribution_percent: float,
     *   decision: string,
     *   decision_label: string,
     *   requires_approval: bool,
     *   requires_down_payment: bool,
     *   requires_risk_validation: bool,
     *   requires_cost_validation: bool,
     *   meets_min_order: bool,
     *   free_shipping_candidate: bool,
     *   meets_min_contribution: bool,
     *   strategic_review_required: bool,
     *   individual_review_required: bool,
     *   review_reasons: list<string>,
     *   line_margin_percents: list<float>,
     *   percentage_floor_applied: bool,
     *   eligible_for_auto_issue: bool,
     *   monthly_target_percent: float,
     *   policy_version: string,
     *   policy_sequence: int,
     *   policy_status: string,
     *   blocking_reasons: list<string>
     * }
     */
    public function evaluateOrder(
        array $lines,
        string $region = 'RM',
        int $pickupCostsNet = 0,
        int $absorbedFreightNet = 0,
        int $paymentFeeNet = 0,
        int $otherVariableCostsNet = 0,
        int $shippingChargedNet = 0,
        ?int $minContributionAmount = null,
        ?float $minContributionPercent = null,
        bool $stockConfirmed = true,
        bool $costConfirmed = true,
        int $partnerCostNet = 0,
    ): array {
        $policy = $this->parameters->policy();
        $taxRate = $this->settings->tax_rate;

        $netProducts = 0;
        $netMerchandiseCost = 0;
        $lineDirectCostsNet = 0;
        $lineMargins = [];
        $hasNegativeLine = false;
        $invalidLineData = false;

        foreach ($lines as $line) {
            if (! isset($line['line_net_total'], $line['line_cost_net'])
                || ! is_numeric($line['line_net_total'])
                || ! is_numeric($line['line_cost_net'])) {
                $invalidLineData = true;

                continue;
            }

            $lineNet = (int) $line['line_net_total'];
            $lineCost = (int) $line['line_cost_net'];
            $lineDirect = max(0, (int) ($line['direct_costs_net'] ?? 0)
                + (int) ($line['partner_cost_net'] ?? 0)
                + (int) ($line['payment_fee_net'] ?? 0));

            if ($lineNet <= 0 || $lineCost <= 0) {
                $invalidLineData = true;
            }

            $lineContribution = $lineNet - $lineCost - $lineDirect;

            if ($lineContribution < 0) {
                $hasNegativeLine = true;
            }

            $lineMargins[] = $lineNet > 0
                ? round(($lineContribution / $lineNet) * 100, 2)
                : 0.0;

            $netProducts += $lineNet;
            $netMerchandiseCost += $lineCost;
            $lineDirectCostsNet += $lineDirect;
        }

        $netRevenue = $netProducts + $shippingChargedNet;
        $taxAmount = (int) round($netRevenue * ($taxRate / 100));
        $totalGross = $netRevenue + $taxAmount;

        $thresholdBaseAmount = $policy->minOrderBase === 'gross' ? $totalGross : $netProducts;
        $meetsMinOrder = $thresholdBaseAmount >= $policy->minOrderAmount;

        // El despacho gratuito es costo (absorbedFreightNet), nunca ingreso.
        $orderVariableCostsNet = $pickupCostsNet
            + $absorbedFreightNet
            + $paymentFeeNet
            + $otherVariableCostsNet
            + $partnerCostNet;
        $variableCostsNet = $lineDirectCostsNet + $orderVariableCostsNet;

        $contributionNet = $netRevenue - $netMerchandiseCost - $variableCostsNet;
        $contributionPercent = $netRevenue > 0
            ? round(($contributionNet / $netRevenue) * 100, 2)
            : 0.0;

        $grossMarginPercent = $netProducts > 0
            ? round((($netProducts - $netMerchandiseCost) / $netProducts) * 100, 2)
            : 0.0;

        $reqMinAmount = $minContributionAmount ?? $policy->minContributionAmount;
        $reqMinPercent = $minContributionPercent ?? $policy->minContributionPercent;
        $percentageIsHardFloor = $policy->minContributionPercentIsHardFloor || $policy->blockByPercentage;

        $dataInvalid = $invalidLineData || $lines === [] || $netRevenue <= 0;
        $dataPending = ! $stockConfirmed || ! $costConfirmed;

        $decision = PricingDecision::fromFinancials(
            dataInvalid: $dataInvalid,
            dataPending: $dataPending,
            contributionNet: $contributionNet,
            marginPercent: $contributionPercent,
            hasNegativeLine: $policy->blockNegativeLines && $hasNegativeLine,
            minContributionAmount: $reqMinAmount,
            targetMarginPercent: $policy->targetMarginPercent,
            strategicReviewBelowPercent: $policy->strategicReviewBelowMarginPercent,
            lowMarginReviewBelowPercent: $policy->lowMarginReviewBelowMarginPercent,
            exceptionReviewBelowPercent: $policy->reviewReferenceMarginPercent,
        );

        $meetsMinContribution = ! $dataInvalid
            && ! $dataPending
            && $contributionNet > 0
            && $contributionNet >= $reqMinAmount;

        if ($percentageIsHardFloor && $contributionPercent < $reqMinPercent) {
            $meetsMinContribution = false;
        }

        $strategicReviewRequired = in_array($decision, [
            PricingDecision::RevisionEstrategica,
            PricingDecision::RevisionBajoMargen,
            PricingDecision::RevisionExcepcion,
        ], true);

        $individualReviewRequired = in_array($decision, [
            PricingDecision::RevisionBajoMargen,
            PricingDecision::RevisionExcepcion,
        ], true);

        $decisionReason = $this->decisionReason($decision, $contributionNet, $contributionPercent, $reqMinAmount);

        $reviewReasons = $decision->requiresApproval() && $decisionReason !== null
            ? [$decisionReason]
            : [];

        $blockingReasons = [];

        if ($decision->blocksAutoIssue() && $decisionReason !== null) {
            $blockingReasons[] = $decisionReason;
        }

        if (! $meetsMinOrder) {
            $blockingReasons[] = sprintf(
                'Bajo mínimo comercial ($%s sobre base %s; mínimo $%s).',
                number_format($thresholdBaseAmount, 0, ',', '.'),
                $policy->minOrderBase === 'gross' ? 'bruta' : 'neta',
                number_format($policy->minOrderAmount, 0, ',', '.')
            );
        }

        if ($policy->blockNegativeLines && $hasNegativeLine) {
            $blockingReasons[] = 'Una o más líneas presentan contribución negativa después de costos directos.';
        }

        $blockingReasons = array_values(array_unique($blockingReasons));

        return [
            'net_products' => $netProducts,
            'net_merchandise_cost' => $netMerchandiseCost,
            'shipping_charged_net' => $shippingChargedNet,
            'variable_costs_net' => $variableCostsNet,
            'net_revenue' => $netRevenue,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'total_gross' => $totalGross,
            'gross_margin_percent' => $grossMarginPercent,
            'contribution_net' => $contributionNet,
            'contribution_percent' => $contributionPercent,
            'decision' => $decision->value,
            'decision_label' => $decision->label(),
            'requires_approval' => $decision->requiresApproval(),
            'requires_down_payment' => $decision->requiresDownPayment(),
            'requires_risk_validation' => $decision->requiresRiskValidation(),
            'requires_cost_validation' => $decision->requiresCostValidation(),
            'meets_min_order' => $meetsMinOrder,
            'free_shipping_candidate' => false,
            'meets_min_contribution' => $meetsMinContribution,
            'strategic_review_required' => $strategicReviewRequired,
            'individual_review_required' => $individualReviewRequired,
            'review_reasons' => $reviewReasons,
            'line_margin_percents' => $lineMargins,
            'percentage_floor_applied' => $percentageIsHardFloor,
            'eligible_for_auto_issue' => $decision === PricingDecision::CumpleObjetivo
                && $meetsMinOrder
                && $meetsMinContribution,
            'monthly_target_percent' => $policy->monthlyAverageMarginPercent,
            'policy_version' => $policy->version,
            'policy_sequence' => $policy->policyVersion,
            'policy_status' => $policy->status,
            'blocking_reasons' => $blockingReasons,
        ];
    }

    private function decisionReason(
        PricingDecision $decision,
        int $contributionNet,
        float $marginPercent,
        int $minContributionAmount,
    ): ?string {
        $margin = number_format($marginPercent, 1, ',', '.');
        $min = number_format($minContributionAmount, 0, ',', '.');

        return match ($decision) {
            PricingDecision::PendienteDatos => 'Datos pendientes: stock o costo no confirmado; no confirmar.',
            PricingDecision::BloqueadoDatos => 'Datos inválidos o R ≤ 0; no confirmar.',
            PricingDecision::BloqueadoContribucion => sprintf(
                'Contribución insuficiente ($%s; mínimo por pedido $%s).',
                number_format($contributionNet, 0, ',', '.'),
                $min,
            ),
            PricingDecision::RevisionLineaNegativa => 'Línea negativa: revisión obligatoria; no liberar automáticamente.',
            PricingDecision::CumpleObjetivo => null,
            PricingDecision::RevisionDireccion => sprintf(
                'Margen del pedido M=%s%% (20–30%%): requiere revisión de Dirección.',
                $margin,
            ),
            PricingDecision::RevisionEstrategica => sprintf(
                'Margen del pedido M=%s%% (15–20%%): requiere revisión estratégica, anticipo y aprobación.',
                $margin,
            ),
            PricingDecision::RevisionBajoMargen => sprintf(
                'Margen del pedido M=%s%% (8–15%%): requiere regla estratégica autorizada o aprobación individual, anticipo, riesgo y costos validados.',
                $margin,
            ),
            PricingDecision::RevisionExcepcion => sprintf(
                'Margen del pedido M=%s%% (0–8%%): requiere aprobación individual, anticipo, riesgo y costos validados; no automatismo.',
                $margin,
            ),
        };
    }
}
