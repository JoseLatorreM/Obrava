<?php

namespace Tests\Feature;

use App\Enums\DeliveryMethod;
use App\Enums\PricingDecision;
use App\Enums\ShippingStatus;
use App\Models\ShippingZone;
use App\Services\Commercial\CommercialParameters;
use App\Services\Commercial\WeightedMarginService;
use App\Services\PricingEngine;
use App\Services\Shipping\ShippingPolicyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Criterios de aceptación TEC02 Rev. 1.2 + Adenda de márgenes Rev. 1.1
 * + Adenda de despacho Rev. 1.2.
 */
class CommercialPolicyRev12Test extends TestCase
{
    use RefreshDatabase;

    private function policy(): \App\Services\Commercial\Data\CommercialPolicy
    {
        return app(CommercialParameters::class)->policy();
    }

    private function configureShippingZonesForTests(): void
    {
        // Tarifas sintéticas exclusivas de pruebas. No representan costos reales de courier.
        ShippingZone::query()->updateOrCreate(['code' => ShippingZone::CODE_RM_STANDARD], [
            'code' => ShippingZone::CODE_RM_STANDARD,
            'name' => 'RM estándar',
            'region' => 'RM',
            'communes' => [],
            'threshold_net' => 99990,
            'tariff_net' => 5000,
            'cost_net' => 3000,
            'requires_quote' => false,
            'is_covered' => true,
            'is_active' => true,
            'sort_order' => 10,
        ]);

        ShippingZone::query()->updateOrCreate(['code' => ShippingZone::CODE_RM_EXTENDED], [
            'code' => ShippingZone::CODE_RM_EXTENDED,
            'name' => 'RM extendida',
            'region' => 'RM',
            'communes' => ['Tiltil'],
            'threshold_net' => 149990,
            'tariff_net' => 8000,
            'cost_net' => 5000,
            'requires_quote' => false,
            'is_covered' => true,
            'is_active' => true,
            'sort_order' => 20,
        ]);

        ShippingZone::query()->updateOrCreate(['code' => ShippingZone::CODE_REST], [
            'code' => ShippingZone::CODE_REST,
            'name' => 'Resto / servicio especial',
            'region' => null,
            'communes' => [],
            'threshold_net' => null,
            'tariff_net' => null,
            'cost_net' => null,
            'requires_quote' => true,
            'is_covered' => true,
            'is_active' => true,
            'sort_order' => 30,
        ]);
    }

    public function test_policy_is_published_with_official_rev_12_values(): void
    {
        $policy = $this->policy();

        $this->assertSame('1.2', $policy->version);
        $this->assertSame(3, $policy->policyVersion);
        $this->assertSame('publicado', $policy->status);
        $this->assertFalse($policy->isDraft());

        $this->assertSame(30.0, $policy->targetMarginPercent);
        $this->assertSame(25.0, $policy->monthlyAverageMarginPercent);
        $this->assertSame(10000, $policy->minContributionAmount);
        $this->assertSame(8.0, $policy->reviewReferenceMarginPercent);
        $this->assertSame(20.0, $policy->strategicReviewBelowMarginPercent);
        $this->assertSame(15.0, $policy->lowMarginReviewBelowMarginPercent);
        $this->assertFalse($policy->minContributionPercentIsHardFloor);
        $this->assertNull($policy->absoluteMarginFloorPercent);
        $this->assertNull($policy->absoluteMarginCeilingPercent);
        $this->assertTrue($policy->blockNegativeLines);

        $this->assertSame([
            'public' => 0.0,
            'registered' => 3.0,
            'recurring' => 5.0,
            'preferred' => 7.0,
            'strategic' => 10.0,
        ], $policy->discountLevels);
        $this->assertSame(3.0, $policy->partnerStandardPercent);
        $this->assertSame(2.0, $policy->partnerMinPercent);
        $this->assertSame(5.0, $policy->partnerMaxPercent);

        $this->assertTrue($policy->shippingChargedByDefault);
        $this->assertFalse($policy->shippingAutomaticFreeShipping);
        $this->assertSame('>', $policy->shippingThresholdComparison);
        $this->assertTrue($policy->shippingNegotiableOnlyOverThreshold);
        $this->assertTrue($policy->shippingRequiresDirectionApproval);
        $this->assertSame(99990, $policy->shippingZones['rm_standard']['threshold_net']);
        $this->assertSame(149990, $policy->shippingZones['rm_extended']['threshold_net']);

        $this->assertFalse($policy->courierCostConfirmed);
        $this->assertFalse($policy->paymentGatewayFeeConfirmed);
        $this->assertNull($policy->paymentGatewayFeePercent);
        $this->assertFalse($policy->flatCostMultiplierApplied);

        $this->assertTrue($policy->catalogImport['require_brand']);
        $this->assertTrue($policy->catalogImport['require_iva']);
        $this->assertTrue($policy->catalogImport['checkout_requires_confirmed_cost']);
        $this->assertFalse($policy->catalogImport['publish_unverified_epp']);
    }

    public function test_price_uses_margin_formula_and_never_a_flat_cost_multiplier(): void
    {
        $engine = app(PricingEngine::class);

        $line = $engine->calculateLine(unitCostNet: 100000, quantity: 1, overrideMarginPercent: 30.0);

        // P = 100.000 / (1 - 0,30) = 142.857. Nunca 100.000 × 1,5 = 150.000.
        $this->assertSame(142857, $line['unit_net_price']);
        $this->assertNotSame(150000, $line['unit_net_price']);
        $this->assertSame(30.0, $line['target_margin_percent']);

        $discounted = $engine->calculateLine(
            unitCostNet: 100000,
            quantity: 1,
            overrideMarginPercent: 30.0,
            overrideDiscountPercent: 10.0,
        );

        $this->assertSame(128571, $discounted['unit_net_price']);
        $this->assertSame(10.0, $discounted['discount_percent']);
    }

    public function test_contribution_minimum_is_an_amount_and_percentage_is_only_a_review_reference(): void
    {
        $engine = app(PricingEngine::class);

        // Contribución $10.000 con solo 5%: cumple el mínimo por monto.
        // El 8% es referencia de revisión, no un piso que impida por sí solo.
        $lowPercentButAmountOk = $engine->evaluateOrder([[
            'line_net_total' => 200000,
            'line_cost_net' => 190000,
        ]], region: 'RM');

        $this->assertSame(10000, $lowPercentButAmountOk['contribution_net']);
        $this->assertSame(5.0, $lowPercentButAmountOk['contribution_percent']);
        $this->assertTrue($lowPercentButAmountOk['meets_min_contribution']);
        $this->assertFalse($lowPercentButAmountOk['percentage_floor_applied']);
        $this->assertSame(3, $lowPercentButAmountOk['policy_sequence']);
        $this->assertSame(PricingDecision::RevisionExcepcion->value, $lowPercentButAmountOk['decision']);
        $this->assertTrue($lowPercentButAmountOk['individual_review_required']);
        $this->assertTrue($lowPercentButAmountOk['requires_down_payment']);
        $this->assertTrue($lowPercentButAmountOk['requires_risk_validation']);
        $this->assertTrue($lowPercentButAmountOk['requires_cost_validation']);

        $belowAmount = $engine->evaluateOrder([[
            'line_net_total' => 50000,
            'line_cost_net' => 41000,
        ]], region: 'RM');

        $this->assertSame(9000, $belowAmount['contribution_net']);
        $this->assertFalse($belowAmount['meets_min_contribution']);
        $this->assertSame(PricingDecision::BloqueadoContribucion->value, $belowAmount['decision']);
        $this->assertContains('Contribución insuficiente ($9.000; mínimo por pedido $10.000).', $belowAmount['blocking_reasons']);
    }

    public function test_strategic_and_individual_reviews_block_automatic_release_without_override(): void
    {
        $engine = app(PricingEngine::class);

        $strategic = $engine->evaluateOrder([[
            'line_net_total' => 100000,
            'line_cost_net' => 81000,
        ]], region: 'RM');

        $this->assertSame(19.0, $strategic['line_margin_percents'][0]);
        $this->assertSame(19.0, $strategic['contribution_percent']);
        $this->assertSame(PricingDecision::RevisionEstrategica->value, $strategic['decision']);
        $this->assertTrue($strategic['strategic_review_required']);
        $this->assertFalse($strategic['individual_review_required']);
        $this->assertFalse($strategic['eligible_for_auto_issue']);
        $this->assertTrue($strategic['requires_down_payment']);

        $individual = $engine->evaluateOrder([[
            'line_net_total' => 200000,
            'line_cost_net' => 186000,
        ]], region: 'RM');

        $this->assertSame(7.0, $individual['line_margin_percents'][0]);
        $this->assertSame(PricingDecision::RevisionExcepcion->value, $individual['decision']);
        $this->assertTrue($individual['strategic_review_required']);
        $this->assertTrue($individual['individual_review_required']);
        $this->assertFalse($individual['eligible_for_auto_issue']);
        $this->assertTrue($individual['requires_down_payment']);

        $atThreshold = $engine->evaluateOrder([[
            'line_net_total' => 100000,
            'line_cost_net' => 80000,
        ]], region: 'RM');

        $this->assertSame(20.0, $atThreshold['line_margin_percents'][0]);
        $this->assertSame(PricingDecision::RevisionDireccion->value, $atThreshold['decision']);
        $this->assertFalse($atThreshold['strategic_review_required']);
        $this->assertFalse($atThreshold['individual_review_required']);
        $this->assertFalse($atThreshold['eligible_for_auto_issue']);
        $this->assertFalse($atThreshold['requires_down_payment']);
    }

    public function test_negative_line_is_never_automatically_released(): void
    {
        $engine = app(PricingEngine::class);

        $evaluation = $engine->evaluateOrder([
            ['line_net_total' => 300000, 'line_cost_net' => 280000],
            ['line_net_total' => 10000, 'line_cost_net' => 12000],
        ], region: 'RM');

        $this->assertSame(18000, $evaluation['contribution_net']);
        $this->assertTrue($evaluation['meets_min_contribution']);
        $this->assertSame(PricingDecision::RevisionLineaNegativa->value, $evaluation['decision']);
        $this->assertFalse($evaluation['eligible_for_auto_issue']);
        $this->assertContains('Una o más líneas presentan contribución negativa después de costos directos.', $evaluation['blocking_reasons']);
    }

    public function test_decision_matrix_matches_the_rev_11_thresholds(): void
    {
        $engine = app(PricingEngine::class);

        $cases = [
            [100000, 70000, PricingDecision::CumpleObjetivo],
            [100000, 80000, PricingDecision::RevisionDireccion],
            [100000, 82000, PricingDecision::RevisionEstrategica],
            [100000, 88000, PricingDecision::RevisionBajoMargen],
            [200000, 185000, PricingDecision::RevisionExcepcion],
        ];

        foreach ($cases as [$revenue, $cost, $expected]) {
            $evaluation = $engine->evaluateOrder([[
                'line_net_total' => $revenue,
                'line_cost_net' => $cost,
            ]], region: 'RM');

            $this->assertSame($expected->value, $evaluation['decision']);
            $this->assertSame($expected === PricingDecision::CumpleObjetivo, $evaluation['eligible_for_auto_issue']);
            $this->assertSame($expected->requiresDownPayment(), $evaluation['requires_down_payment']);
        }
    }

    public function test_low_margin_line_does_not_block_the_aggregate_order(): void
    {
        $engine = app(PricingEngine::class);

        $evaluation = $engine->evaluateOrder([
            ['line_net_total' => 5000, 'line_cost_net' => 4500],   // 10%, línea baja
            ['line_net_total' => 45000, 'line_cost_net' => 22500], // 50%, línea alta
        ], region: 'RM');

        $this->assertSame(10.0, $evaluation['line_margin_percents'][0]);
        $this->assertSame(46.0, $evaluation['contribution_percent']);
        $this->assertSame(PricingDecision::CumpleObjetivo->value, $evaluation['decision']);
        $this->assertTrue($evaluation['eligible_for_auto_issue']);
    }

    public function test_free_shipping_is_a_cost_and_invalid_data_blocks_confirmation(): void
    {
        $engine = app(PricingEngine::class);

        $withoutFreight = $engine->evaluateOrder([[
            'line_net_total' => 50000,
            'line_cost_net' => 38000,
        ]], region: 'RM', shippingChargedNet: 0, absorbedFreightNet: 0);

        $withFreight = $engine->evaluateOrder([[
            'line_net_total' => 50000,
            'line_cost_net' => 38000,
        ]], region: 'RM', shippingChargedNet: 0, absorbedFreightNet: 2000);

        $this->assertSame(12000, $withoutFreight['contribution_net']);
        $this->assertSame(10000, $withFreight['contribution_net']);
        $this->assertSame(20.0, $withFreight['contribution_percent']);
        $this->assertSame(PricingDecision::RevisionDireccion->value, $withFreight['decision']);

        $invalid = $engine->evaluateOrder([[
            'line_net_total' => 0,
            'line_cost_net' => 1000,
        ]], region: 'RM');

        $this->assertSame(PricingDecision::BloqueadoDatos->value, $invalid['decision']);
        $this->assertFalse($invalid['eligible_for_auto_issue']);

        $pendingStock = $engine->evaluateOrder([[
            'line_net_total' => 100000,
            'line_cost_net' => 70000,
        ]], region: 'RM', stockConfirmed: false);

        $this->assertSame(PricingDecision::PendienteDatos->value, $pendingStock['decision']);
        $this->assertFalse($pendingStock['eligible_for_auto_issue']);
    }

    public function test_monthly_weighted_margin_uses_sums_and_not_average_percentages(): void
    {
        $service = app(WeightedMarginService::class);

        $result = $service->calculate([
            ['revenue_net' => 1000, 'contribution_net' => 300],  // 30%
            ['revenue_net' => 9000, 'contribution_net' => 450],  // 5%
        ]);

        $this->assertSame(10000, $result['revenue_net']);
        $this->assertSame(750, $result['contribution_net']);
        $this->assertEqualsWithDelta(7.5, $result['margin_percent'], 0.01);
        $this->assertSame(25.0, $result['target_percent']);
        $this->assertTrue($result['below_target']);
        $this->assertNotEqualsWithDelta(17.5, $result['margin_percent'], 0.01);

        $withReversal = $service->calculate([
            ['revenue_net' => 10000, 'contribution_net' => 750],
            ['revenue_net' => -1000, 'contribution_net' => -100],
        ]);

        $this->assertSame(9000, $withReversal['revenue_net']);
        $this->assertSame(650, $withReversal['contribution_net']);
        $this->assertEqualsWithDelta(7.22, $withReversal['margin_percent'], 0.01);
    }

    public function test_shipping_is_charged_by_default_and_only_negotiable_over_the_strict_threshold(): void
    {
        $this->configureShippingZonesForTests();
        $shipping = app(ShippingPolicyService::class);

        $atStandardThreshold = $shipping->evaluate(99990, DeliveryMethod::Despacho, 'RM', 'Santiago');
        $this->assertSame(ShippingStatus::Cotizado, $atStandardThreshold['status']);
        $this->assertSame(5000, $atStandardThreshold['charged_net']);
        $this->assertFalse($atStandardThreshold['requires_approval']);
        $this->assertFalse($atStandardThreshold['snapshot']['automatic_free_shipping']);

        $overStandardThreshold = $shipping->evaluate(99991, DeliveryMethod::Despacho, 'RM', 'Santiago');
        $this->assertSame(ShippingStatus::Negociable, $overStandardThreshold['status']);
        $this->assertSame(5000, $overStandardThreshold['charged_net']);
        $this->assertTrue($overStandardThreshold['requires_approval']);
        $this->assertTrue($overStandardThreshold['snapshot']['negotiable_only_over_threshold']);
        $this->assertSame('>', $overStandardThreshold['snapshot']['comparison']);

        $atExtendedThreshold = $shipping->evaluate(149990, DeliveryMethod::Despacho, 'RM', 'Tiltil');
        $this->assertSame(ShippingStatus::Cotizado, $atExtendedThreshold['status']);
        $this->assertSame(8000, $atExtendedThreshold['charged_net']);

        $overExtendedThreshold = $shipping->evaluate(149991, DeliveryMethod::Despacho, 'RM', 'Tiltil');
        $this->assertSame(ShippingStatus::Negociable, $overExtendedThreshold['status']);
        $this->assertSame(8000, $overExtendedThreshold['charged_net']);
        $this->assertTrue($overExtendedThreshold['requires_approval']);
    }

    public function test_shipping_uses_published_threshold_when_admin_zone_has_none(): void
    {
        $this->configureShippingZonesForTests();
        ShippingZone::query()->where('code', ShippingZone::CODE_RM_STANDARD)->update(['threshold_net' => null]);

        $evaluation = app(ShippingPolicyService::class)
            ->evaluate(99991, DeliveryMethod::Despacho, 'RM', 'Santiago');

        $this->assertSame(99990, $evaluation['threshold_net']);
        $this->assertSame(ShippingStatus::Negociable, $evaluation['status']);
        $this->assertSame(5000, $evaluation['charged_net']);

        // Un umbral $0 no puede saltarse el control: vuelve al publicado.
        ShippingZone::query()->where('code', ShippingZone::CODE_RM_STANDARD)->update(['threshold_net' => 0]);
        $zeroThreshold = app(ShippingPolicyService::class)
            ->evaluate(99991, DeliveryMethod::Despacho, 'RM', 'Santiago');

        $this->assertSame(99990, $zeroThreshold['threshold_net']);
        $this->assertSame(ShippingStatus::Negociable, $zeroThreshold['status']);
    }

    public function test_unconfirmed_costs_are_not_invented_by_the_engine(): void
    {
        $engine = app(PricingEngine::class);

        $evaluation = $engine->evaluateOrder([[
            'line_net_total' => 100000,
            'line_cost_net' => 70000,
        ]], region: 'RM');

        $this->assertSame(0, $evaluation['variable_costs_net']);
        $this->assertSame(30000, $evaluation['contribution_net']);
        $this->assertFalse($this->policy()->paymentGatewayFeeConfirmed);
        $this->assertFalse($this->policy()->courierCostConfirmed);
    }
}
