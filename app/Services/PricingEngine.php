<?php

namespace App\Services;

use App\Models\Company;
use App\Models\PriceRule;
use App\Models\Product;
use App\Models\SupplierOffer;
use App\Settings\SiteSettings;

class PricingEngine
{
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
     *   rule_version: int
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
        $settings = app(SiteSettings::class);
        $rule = $this->resolveRule($product, $offer, $company, $quantity);

        $marginPercent = $overrideMarginPercent ?? ($rule?->target_margin_percent ?? $settings->default_target_margin_percent);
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
            'rule_version' => $rule?->version ?? $settings->policy_version,
        ];
    }

    /**
     * Evaluates full order profitability, minimum order ($50.000), RM free shipping (> $99.999),
     * and real contribution (IVA is never revenue).
     *
     * @param  array<int, array{line_net_total: int, line_cost_net: int}>  $lines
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
     *   meets_min_order: bool,
     *   free_shipping_candidate: bool,
     *   meets_min_contribution: bool,
     *   eligible_for_auto_issue: bool,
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
    ): array {
        $settings = app(SiteSettings::class);
        $taxRate = $settings->tax_rate;

        $netProducts = 0;
        $netMerchandiseCost = 0;
        $hasBelowCostLine = false;

        foreach ($lines as $line) {
            $netProducts += (int) $line['line_net_total'];
            $netMerchandiseCost += (int) $line['line_cost_net'];
            if ((int) $line['line_net_total'] < (int) $line['line_cost_net']) {
                $hasBelowCostLine = true;
            }
        }

        $netRevenue = $netProducts + $shippingChargedNet;
        $taxAmount = (int) round($netRevenue * ($taxRate / 100));
        $totalGross = $netRevenue + $taxAmount;

        $thresholdBaseAmount = $settings->threshold_calculation_base === 'gross' ? $totalGross : $netProducts;
        $meetsMinOrder = $thresholdBaseAmount >= $settings->min_order_amount;

        $exceedsFreeShippingThreshold = $settings->free_shipping_operator === '>='
            ? $thresholdBaseAmount >= $settings->free_shipping_threshold
            : $thresholdBaseAmount > $settings->free_shipping_threshold;

        $inLaunchRegion = strtoupper(trim($region)) === strtoupper(trim($settings->launch_region));
        $freeShippingCandidate = $inLaunchRegion && $exceedsFreeShippingThreshold;

        $variableCostsNet = $pickupCostsNet + $absorbedFreightNet + $paymentFeeNet + $otherVariableCostsNet;
        $contributionNet = $netRevenue - $netMerchandiseCost - $variableCostsNet;
        $contributionPercent = $netRevenue > 0
            ? round(($contributionNet / $netRevenue) * 100, 2)
            : 0.0;

        $grossMarginPercent = $netProducts > 0
            ? round((($netProducts - $netMerchandiseCost) / $netProducts) * 100, 2)
            : 0.0;

        $reqMinAmount = $minContributionAmount ?? $settings->min_contribution_amount;
        $reqMinPercent = $minContributionPercent ?? $settings->min_contribution_percent;

        $meetsMinContribution = ! $hasBelowCostLine
            && $contributionNet > 0
            && $contributionNet >= $reqMinAmount
            && $contributionPercent >= $reqMinPercent;

        if (! $meetsMinContribution) {
            $freeShippingCandidate = false;
        }

        $blockingReasons = [];
        if (! $meetsMinOrder) {
            $blockingReasons[] = sprintf(
                'Bajo mínimo comercial ($%s sobre base %s; mínimo $%s).',
                number_format($thresholdBaseAmount, 0, ',', '.'),
                $settings->threshold_calculation_base === 'gross' ? 'bruta' : 'neta',
                number_format($settings->min_order_amount, 0, ',', '.')
            );
        }

        if ($hasBelowCostLine) {
            $blockingReasons[] = 'Una o más líneas quedan bajo el costo neto de proveedor.';
        }

        if (! $meetsMinContribution) {
            $blockingReasons[] = sprintf(
                'Contribución insuficiente ($%s / %s%%; mínimo requerido $%s / %s%%).',
                number_format($contributionNet, 0, ',', '.'),
                number_format($contributionPercent, 1, ',', '.'),
                number_format($reqMinAmount, 0, ',', '.'),
                number_format($reqMinPercent, 1, ',', '.')
            );
        }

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
            'meets_min_order' => $meetsMinOrder,
            'free_shipping_candidate' => $freeShippingCandidate,
            'meets_min_contribution' => $meetsMinContribution,
            'eligible_for_auto_issue' => $meetsMinOrder && $meetsMinContribution,
            'blocking_reasons' => $blockingReasons,
        ];
    }
}
