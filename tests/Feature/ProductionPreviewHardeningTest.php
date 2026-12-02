<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Filament\Pages\ManageSiiSettings;
use App\Filament\Resources\InvoiceRefResource;
use App\Filament\Resources\SiiCafResource;
use App\Models\InvoiceRef;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionPreviewHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_security_headers_and_noindex_robots_are_enforced_globally(): void
    {
        config()->set('obrava.preview.noindex', true);

        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('<meta name="robots" content="noindex, nofollow, noarchive">', false);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /');
    }

    public function test_open_company_registration_is_blocked_against_spam(): void
    {
        config()->set('obrava.preview.company_registration_enabled', false);

        $this->get('/registro-empresa')
            ->assertOk()
            ->assertSee('Incorporación B2B asistida')
            ->assertDontSee('name="password"', false);

        $this->post('/registro-empresa', [
            'rut' => '76.543.210-3',
            'business_name' => 'Spam SpA',
            'contact_email' => 'spam@test.cl',
        ])->assertForbidden();
    }

    public function test_webpay_sii_and_webhooks_are_hidden_and_blocked_in_preview_mode(): void
    {
        config()->set('transbank.enabled', false);
        config()->set('sii.enabled', false);
        config()->set('obrava.preview.webhooks_enabled', false);

        $cliente = User::where('email', 'cliente@obrava.cl')->firstOrFail();
        $admin = User::where('role', UserRole::Admin)->firstOrFail();

        $order = Order::create([
            'company_id' => $cliente->activeCompany()->id,
            'user_id' => $cliente->id,
            'status' => OrderStatus::PendienteValidacion,
            'payment_status' => 'pendiente',
            'invoice_status' => 'pendiente_emision',
            'customer_type' => 'empresa',
            'customer_name' => 'Demo',
            'customer_email' => 'cliente@obrava.cl',
            'delivery_method' => 'retiro',
            'subtotal' => 100000,
            'tax' => 19000,
            'shipping_cost' => 0,
            'total' => 119000,
        ]);

        $invoice = InvoiceRef::create([
            'order_id' => $order->id,
            'company_id' => $cliente->activeCompany()->id,
            'dte_type' => 33,
            'folio' => '1',
            'net_amount' => 100000,
            'tax_amount' => 19000,
            'total_amount' => 119000,
            'status' => 'emitida',
            'private_pdf_path' => 'sii/fake.pdf',
            'private_xml_path' => 'sii/fake.xml',
        ]);

        // Portal UI hides Webpay button and SII downloads
        $this->actingAs($cliente)
            ->get(route('portal.ordenes'))
            ->assertOk()
            ->assertDontSee('Pagar con Webpay');

        $this->actingAs($cliente)
            ->get(route('portal.facturas'))
            ->assertOk()
            ->assertSee('Módulo de facturación electrónica en despliegue')
            ->assertDontSee(route('portal.facturas.pdf', $invoice));

        // Server-side endpoints return 404 when disabled
        $this->actingAs($cliente)->post(route('portal.ordenes.webpay', $order))->assertNotFound();
        $this->actingAs($cliente)->get(route('portal.facturas.pdf', $invoice))->assertNotFound();
        $this->actingAs($cliente)->get(route('portal.facturas.xml', $invoice))->assertNotFound();
        $this->get('/checkout/webpay/retorno?token_ws=abc')->assertNotFound();
        $this->post('/webhooks/transbank', [])->assertNotFound();

        // Filament SII modules are hidden from Admin when sii.enabled = false
        $this->actingAs($admin);
        $this->assertFalse(ManageSiiSettings::canAccess());
        $this->assertFalse(SiiCafResource::canAccess());
        $this->assertFalse(InvoiceRefResource::canAccess());
        $this->get(route('admin.dte.pdf', $invoice))->assertNotFound();
    }
}
