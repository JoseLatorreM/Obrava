<?php

namespace Tests\Feature;

use App\Enums\CustomerType;
use App\Enums\DeliveryMethod;
use App\Enums\ShippingStatus;
use App\Enums\UserRole;
use App\Models\Quote;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\Shipping\ShippingApprovalService;
use App\Services\Shipping\ShippingPolicyService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Casos oficiales TEC03 Rev. 1.2 — Pruebas de despacho.
 * Tarifas y costos son fixtures de prueba; no representan costos de courier reales.
 */
class ShippingPolicyRev12CasesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ShippingZone::query()->updateOrCreate(['code' => ShippingZone::CODE_RM_STANDARD], [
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
    }

    public function test_s12_01_rm_standard_at_threshold_is_charged_not_negotiable(): void
    {
        $result = $this->evaluate(99990, 'Santiago');

        $this->assertSame('COBRADO_NO_NEGOCIABLE', $result['status']->code());
        $this->assertSame(5000, $result['charged_net']);
        $this->assertFalse($result['requires_approval']);
    }

    public function test_s12_02_rm_standard_over_threshold_is_charged_negotiable(): void
    {
        $result = $this->evaluate(99991, 'Santiago');

        $this->assertSame('COBRADO_NEGOCIABLE', $result['status']->code());
        $this->assertSame(5000, $result['charged_net']);
        $this->assertTrue($result['requires_approval']);
    }

    public function test_s12_03_rm_extended_at_threshold_is_charged_not_negotiable(): void
    {
        $result = $this->evaluate(149990, 'Tiltil');

        $this->assertSame('COBRADO_NO_NEGOCIABLE', $result['status']->code());
        $this->assertSame(8000, $result['charged_net']);
        $this->assertFalse($result['requires_approval']);
    }

    public function test_s12_04_rm_extended_over_threshold_is_charged_negotiable(): void
    {
        $result = $this->evaluate(149991, 'Tiltil');

        $this->assertSame('COBRADO_NEGOCIABLE', $result['status']->code());
        $this->assertSame(8000, $result['charged_net']);
        $this->assertTrue($result['requires_approval']);
    }

    public function test_s12_05_authorized_benefit_with_valid_profitability_is_beneficio_autorizado(): void
    {
        $quote = $this->quoteWithProfitability(
            merchandiseNet: 120000,
            internalCost: 80000,
            variableCosts: 5000,
        );

        $result = app(ShippingApprovalService::class)->approve(
            quote: $quote,
            actor: $this->admin(),
            benefitNet: 0,
            notes: 'Beneficio autorizado por Dirección; rentabilidad validada.',
        );

        $this->assertSame('BENEFICIO_AUTORIZADO', $result['quote']->shipping_status->code());
        $this->assertSame(5000, $result['quote']->shipping_cost);
    }

    public function test_s12_06_benefit_without_profitability_goes_to_revision_rentabilidad(): void
    {
        $quote = $this->quoteWithProfitability(
            merchandiseNet: 120000,
            internalCost: 111000,
            variableCosts: 5000,
        );

        try {
            app(ShippingApprovalService::class)->approve(
                quote: $quote,
                actor: $this->admin(),
                benefitNet: 0,
                notes: 'Beneficio solicitado sin rentabilidad validada.',
            );

            $this->fail('La aprobación debía rechazarse por rentabilidad.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('revisión de rentabilidad', $exception->getMessage());
        }

        $quote->refresh();

        $this->assertSame(ShippingStatus::RevisionRentabilidad, $quote->shipping_status);
        $this->assertSame('REVISION_RENTABILIDAD', $quote->shipping_status->code());
        $this->assertSame(5000, $quote->shipping_cost);
        $this->assertSame(0, $quote->shipping_benefit_net);
    }

    public function test_s12_07_uncovered_zone_remains_pending_despacho(): void
    {
        ShippingZone::query()
            ->where('code', ShippingZone::CODE_RM_EXTENDED)
            ->update(['is_covered' => false]);

        $result = $this->evaluate(200000, 'Tiltil');

        $this->assertSame('PENDIENTE_DESPACHO', $result['status']->code());
        $this->assertSame(0, $result['charged_net']);
    }

    public function test_s12_08_standard_zone_below_threshold_is_charged_not_negotiable(): void
    {
        $result = $this->evaluate(40000, 'Santiago');

        $this->assertSame('COBRADO_NO_NEGOCIABLE', $result['status']->code());
        $this->assertSame(5000, $result['charged_net']);
        $this->assertFalse($result['requires_approval']);
    }

    /**
     * @return array<string, mixed>
     */
    private function evaluate(int $baseNet, string $commune): array
    {
        return app(ShippingPolicyService::class)->evaluate(
            baseNet: $baseNet,
            deliveryMethod: DeliveryMethod::Despacho,
            region: 'RM',
            commune: $commune,
        );
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    private function quoteWithProfitability(int $merchandiseNet, int $internalCost, int $variableCosts): Quote
    {
        $quote = Quote::create([
            'status' => \App\Enums\QuoteStatus::Emitida,
            'customer_type' => CustomerType::Empresa,
            'customer_name' => 'Prueba TEC03',
            'customer_email' => 'tec03@obrava.cl',
            'delivery_method' => DeliveryMethod::Despacho,
            'delivery_region' => 'RM',
            'delivery_commune' => 'Santiago',
            'subtotal' => $merchandiseNet,
            'tax' => 0,
            'shipping_cost' => 5000,
            'total' => $merchandiseNet + 5000,
            'shipping_status' => ShippingStatus::Negociable,
            'shipping_tariff_net' => 5000,
            'shipping_benefit_net' => 0,
            'shipping_cost_net' => 3000,
            'shipping_snapshot' => ['legacy' => false],
            'internal_cost_net' => $internalCost,
            'internal_variable_costs' => $variableCosts,
            'internal_contribution_net' => 0,
            'internal_contribution_percent' => 0,
            'price_rule_snapshot' => ['requires_down_payment' => false],
        ]);

        $quote->items()->create([
            'name' => 'Producto de prueba TEC03',
            'sku' => 'TEC03-001',
            'unit_price' => $merchandiseNet,
            'unit_net_price' => $merchandiseNet,
            'quantity' => 1,
            'line_total' => $merchandiseNet,
            'line_net_total' => $merchandiseNet,
            'internal_unit_cost' => $internalCost,
            'internal_margin_percent' => 0,
        ]);

        return $quote;
    }
}
