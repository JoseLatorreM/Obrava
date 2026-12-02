<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\UserRole;
use App\Mail\OrderConfirmedMail;
use App\Mail\QuoteCreatedMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Quote;
use App\Models\User;
use App\Services\CartService;
use App\Services\QuoteService;
use Database\Seeders\DatabaseSeeder;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CommerceFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('transbank.enabled', true);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_render_with_brand_identity(): void
    {
        $product = Product::firstOrFail();

        $this->get('/')
            ->assertOk()
            ->assertSee('OBRAVA.CL')
            ->assertSee('Compra. Cotiza.')
            ->assertSee('Abastece.')
            ->assertSee('Tu aliado de abastecimiento.')
            ->assertDontSee('Si tu obra va con todo');
        $this->get('/productos')->assertOk()->assertSee($product->name);
        $this->get('/categoria/'.$product->category->slug)->assertOk()->assertSee($product->category->name);
        $this->get('/producto/'.$product->slug)->assertOk()->assertSee($product->name);
        $this->get('/empresas')->assertOk()->assertSee('Simplificamos tus compras.');
        $this->get('/solicitar-cotizacion')->assertOk();
        $this->get('/registro-empresa')->assertOk();
        $this->get('/conocenos')->assertOk()->assertSee('OBRAVA.CL');
        $this->get('/contacto')->assertOk()->assertSee('Contacto');
        $this->get('/terminos-y-condiciones')->assertOk();
        $this->get('/politicas')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
    }

    public function test_quote_creation_pdf_and_conversion_to_order(): void
    {
        Mail::fake();

        $product = Product::firstOrFail();
        $cart = app(CartService::class)->add($product, 2);

        $response = $this->post('/cotizar', [
            'customer_type' => 'empresa',
            'customer_name' => 'Juan Pérez',
            'customer_email' => 'juan@constructora.cl',
            'customer_phone' => '+56912345678',
            'customer_rut' => '76.123.456-0',
            'business_name' => 'Constructora Norte SpA',
            'business_activity' => 'Construcción de obras civiles',
            'delivery_method' => 'retiro',
            'notes' => 'Necesitamos despacho a faena la próxima semana.',
        ]);

        $quote = Quote::firstOrFail();
        $response->assertRedirect(route('cotizacion.show', $quote));
        $this->assertSame($product->price * 2, $quote->total);

        Mail::assertSent(QuoteCreatedMail::class);

        $this->get(route('cotizacion.pdf', $quote))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $order = app(QuoteService::class)->convertToOrder($quote);
        $this->assertSame($quote->total, $order->total);
        $this->assertSame(QuoteStatus::Aceptada, $quote->fresh()->status);
    }

    public function test_checkout_webpay_return_approves_order(): void
    {
        Mail::fake();

        $product = Product::firstOrFail();
        $order = Order::create([
            'status' => OrderStatus::PendientePago,
            'customer_type' => 'persona',
            'customer_name' => 'María Soto',
            'customer_email' => 'maria@ejemplo.cl',
            'customer_phone' => '+56987654321',
            'delivery_method' => 'retiro',
            'subtotal' => 84034,
            'tax' => 15966,
            'shipping_cost' => 0,
            'total' => 100000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'gateway' => 'webpay_plus',
            'status' => 'initiated',
            'amount' => 100000,
            'token' => 'test-token-123',
            'buy_order' => $order->number,
        ]);

        Http::fake([
            'https://webpay3gint.transbank.cl/rswebpaytransaction/api/webpay/v1.2/transactions/test-token-123' => Http::response([
                'status' => 'AUTHORIZED',
                'response_code' => 0,
                'authorization_code' => '1213',
                'amount' => 100000,
                'buy_order' => $order->number,
            ]),
        ]);

        $this->get('/checkout/webpay/retorno?token_ws=test-token-123')
            ->assertRedirect(route('checkout.confirmacion', $order));

        $this->assertSame(OrderStatus::Pagado, $order->fresh()->status);
        Mail::assertSent(OrderConfirmedMail::class);
    }

    public function test_admin_panel_access_control(): void
    {
        $admin = User::where('role', UserRole::Admin)->firstOrFail();
        $cliente = User::where('role', UserRole::Cliente)->firstOrFail();
        $panel = new Panel;

        $this->assertTrue($admin->canAccessPanel($panel));
        $this->assertFalse($cliente->canAccessPanel($panel));

        // Invitados son enviados al login propio de admin
        $this->get('/panel')->assertRedirect('/admin/login');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Acceso Panel Administrativo');

        // Un cliente autenticado recibe 404 en cualquier ruta administrativa
        $this->actingAs($cliente)->get('/panel')->assertNotFound();
        $this->actingAs($cliente)->get('/administracion')->assertNotFound();
        $this->actingAs($cliente)->get('/admin')->assertNotFound();
        $this->actingAs($cliente)->get('/admin/login')->assertNotFound();
        $this->actingAs($cliente)->get('/admin/products')->assertNotFound();

        // Un cliente no puede iniciar sesión en el login administrativo
        $this->post('/logout');
        $this->post('/admin/login', [
            'email' => 'cliente@obrava.cl',
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // El administrador inicia sesión en su vista dedicada y entra al panel real
        $this->post('/admin/login', [
            'email' => 'admin@obrava.cl',
            'password' => 'password',
        ])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk();
    }
}
