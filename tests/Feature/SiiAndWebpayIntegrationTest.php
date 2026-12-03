<?php

namespace Tests\Feature;

use App\Enums\CompanyMemberRole;
use App\Enums\CompanyStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\AuditEvent;
use App\Models\Company;
use App\Models\Department;
use App\Models\InvoiceRef;
use App\Models\Membership;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\Payment\Contracts\PaymentGateway;
use App\Services\QuoteWorkflowService;
use App\Services\Rfq\RfqIntakeService;
use App\Services\Sii\SiiDteService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiiAndWebpayIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('transbank.enabled', true);
        config()->set('sii.enabled', true);
        $this->seed(DatabaseSeeder::class);
        $this->configureTestShippingZones();
    }

    /**
     * Tarifas sintéticas de suite para aislar la integración SII/Webpay.
     * No representan costos reales de courier.
     */
    private function configureTestShippingZones(): void
    {
        ShippingZone::query()->updateOrCreate(['code' => ShippingZone::CODE_RM_STANDARD], [
            'name' => 'RM estándar',
            'region' => 'RM',
            'communes' => [],
            'threshold_net' => 100000000,
            'tariff_net' => 5000,
            'cost_net' => 3000,
            'requires_quote' => false,
            'is_covered' => true,
            'is_active' => true,
            'sort_order' => 10,
        ]);

        ShippingZone::query()->updateOrCreate(['code' => ShippingZone::CODE_REST], [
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

    public function test_b2b_order_webpay_sdk_payment_auto_issues_xsd_valid_signed_dte_33_and_credit_note_61(): void
    {
        Storage::fake('local');
        Mail::fake();

        $sii = app(SiiDteService::class);
        $emitter = $sii->activeEmitter();
        $emitter->update([
            'environment' => 'certificacion',
            'rut_emisor' => '76123456-0',
            'razon_social' => 'OBRAVA SPA',
            'giro' => 'COMERCIALIZACION DE INSUMOS INDUSTRIALES',
            'acteco' => 466302,
            'direccion_origen' => 'Av Providencia 1200',
            'comuna_origen' => 'Providencia',
            'ciudad_origen' => 'Santiago',
            'resolucion_fecha' => '2026-01-15',
            'resolucion_numero' => 0,
            'auto_issue_on_payment' => true,
            'auto_send_to_sii' => false,
        ]);

        // 1. Export a real PKCS#12 (.pfx) digital signature using Derafu's RSA key + complete Subject DN (with emailAddress)
        $pkeyPem = (string) file_get_contents(base_path('vendor/derafu/certificate/tests/fixtures/san-id.key.pem'));
        $pkeyObj = openssl_pkey_get_private($pkeyPem);
        $this->assertNotFalse($pkeyObj);

        $sslConfig = ['digest_alg' => 'sha256'];
        $openSslConf = getenv('OPENSSL_CONF');

        if (is_string($openSslConf) && $openSslConf !== '') {
            $sslConfig['config'] = $openSslConf;
        } elseif (PHP_OS_FAMILY === 'Windows') {
            $sslConfig['config'] = 'C:\\php\\extras\\ssl\\openssl.cnf';
        }

        $csr = openssl_csr_new([
            'countryName' => 'CL',
            'organizationName' => 'OBRAVA SPA',
            'commonName' => 'Representante Legal OBRAVA',
            'serialNumber' => '15111222-6',
            'emailAddress' => 'firma@obrava.cl',
        ], $pkeyObj, $sslConfig);
        $this->assertNotFalse($csr, 'No se pudo generar CSR: '.(openssl_error_string() ?: ''));

        $x509 = openssl_csr_sign($csr, null, $pkeyObj, 365, $sslConfig);
        $this->assertNotFalse($x509, 'No se pudo firmar certificado X.509: '.(openssl_error_string() ?: ''));

        $certPem = '';
        openssl_x509_export($x509, $certPem);

        $pfxBinary = '';
        $exported = openssl_pkcs12_export($certPem, $pfxBinary, $pkeyPem, 'ClaveFirma2026!');
        $this->assertTrue($exported, 'No se pudo exportar PKCS#12 de prueba.');

        $emitter = $sii->uploadCertificate($emitter, $pfxBinary, 'ClaveFirma2026!');
        $this->assertTrue($emitter->hasValidCertificate());
        $this->assertSame('15111222-6', $emitter->cert_rut_titular);

        // 2. Register official SII CAF XML ranges for DTE 33 (Factura) and DTE 61 (Nota de Crédito)
        $pubKeyPem = (string) openssl_pkey_get_details($pkeyObj)['key'];

        $caf33Xml = $this->buildTestCafXml('76123456-0', 'OBRAVA SPA', 33, 1, 50, $pkeyPem, $pubKeyPem);
        $caf61Xml = $this->buildTestCafXml('76123456-0', 'OBRAVA SPA', 61, 1, 20, $pkeyPem, $pubKeyPem);

        $caf33 = $sii->registerCafXml($caf33Xml, 'certificacion');
        $caf61 = $sii->registerCafXml($caf61Xml, 'certificacion');
        $this->assertSame(50, $caf33->remainingFolios());
        $this->assertSame(20, $caf61->remainingFolios());

        // 3. Create B2B RFQ -> Issue Quote -> Approve Quote with Client PO (OC 801)
        $cliente = User::where('email', 'cliente@obrava.cl')->firstOrFail();
        $admin = User::where('role', UserRole::Admin)->firstOrFail();

        $rfq = app(RfqIntakeService::class)->submit(
            payload: [
                'title' => 'Compra Equipos Obra Norte',
                'delivery_region' => 'RM',
                'raw_text' => '2 unidad PA-HER-003 Rotomartillo industrial',
            ],
            company: $cliente->activeCompany(),
            actor: $cliente,
        );

        $quote = app(QuoteWorkflowService::class)->issueFromRfq(
            $rfq,
            $admin,
            supervisorOverride: true,
            overrideReason: 'Prueba SII: revisión de Dirección por costos directos.',
        );
        $approval = app(QuoteWorkflowService::class)->approveAndCreateOrder($quote, $cliente, 'OC-2026-7788');
        $this->assertTrue($approval['ok']);

        /** @var Order $order */
        $order = $approval['order'];

        // 4. Initiate payment from Portal Empresa via official Transbank SDK
        Http::fake([
            'https://webpay3gint.transbank.cl/rswebpaytransaction/api/webpay/v1.2/transactions' => Http::response([
                'token' => 'tbk-sdk-token-001',
                'url' => 'https://webpay3gint.transbank.cl/webpayserver/initTransaction',
            ], 200),
            'https://webpay3gint.transbank.cl/rswebpaytransaction/api/webpay/v1.2/transactions/tbk-sdk-token-001' => Http::response([
                'vci' => 'TSY',
                'amount' => $order->total,
                'status' => 'AUTHORIZED',
                'buy_order' => $order->number,
                'session_id' => 'OBR-'.$order->id,
                'card_detail' => ['card_number' => '6623'],
                'accounting_date' => '1130',
                'transaction_date' => '2026-11-30T15:00:00.000Z',
                'authorization_code' => '1213',
                'payment_type_code' => 'VD',
                'response_code' => 0,
                'installments_number' => 0,
            ], 200),
            'https://webpay3gint.transbank.cl/rswebpaytransaction/api/webpay/v1.2/transactions/tbk-sdk-token-001/refunds' => Http::response([
                'type' => 'NULLIFIED',
                'authorization_code' => '9988',
                'authorization_date' => '2026-11-30T15:05:00.000Z',
                'nullified_amount' => $order->total,
                'balance' => 0,
                'response_code' => 0,
            ], 200),
        ]);

        $this->actingAs($cliente)
            ->post(route('portal.ordenes.webpay', $order))
            ->assertOk()
            ->assertSee('tbk-sdk-token-001');

        // 5. Webpay return commits via SDK and auto-issues legal signed DTE 33!
        $this->actingAs($cliente)
            ->get(route('checkout.webpay.return', ['token_ws' => 'tbk-sdk-token-001']))
            ->assertRedirect(route('portal.ordenes'));

        $order->refresh();
        $skippedEvent = AuditEvent::where('event_type', 'sii.auto_issue_skipped')->latest('id')->first();
        $this->assertNull($skippedEvent, 'SII auto-issue skipped: '.($skippedEvent?->reason ?? ''));
        $this->assertSame(OrderStatus::Pagado, $order->status);
        $this->assertSame('pagado', $order->payment_status);
        $this->assertSame('emitida', $order->invoice_status);

        $dte33 = InvoiceRef::where('order_id', $order->id)->where('dte_type', 33)->firstOrFail();
        $this->assertSame('1', $dte33->folio);
        $this->assertSame($order->total, $dte33->total_amount);
        $this->assertNotNull($dte33->private_pdf_path);
        $this->assertNotNull($dte33->private_xml_path);
        $this->assertNotNull($dte33->private_envelope_xml_path);

        // Signed XML contains SII Signature, TED stamp, and Client Purchase Order Reference 801!
        $signedXml = (string) Storage::disk('local')->get($dte33->private_xml_path);
        $this->assertStringContainsString('<TipoDTE>33</TipoDTE>', $signedXml);
        $this->assertStringContainsString('<TED version="1.0">', $signedXml);
        $this->assertStringContainsString('<Signature xmlns="http://www.w3.org/2000/09/xmldsig#">', $signedXml);
        $this->assertStringContainsString('<TpoDocRef>801</TpoDocRef>', $signedXml);
        $this->assertStringContainsString('OC-2026-7788', $signedXml);

        // Signed EnvioDTE envelope contains Caratula, SubTotDTE, and XML-DSig signature
        $envelopeXml = (string) Storage::disk('local')->get($dte33->private_envelope_xml_path);
        $this->assertStringContainsString('<EnvioDTE', $envelopeXml);
        $this->assertStringContainsString('<Caratula version="1.0">', $envelopeXml);
        $this->assertStringContainsString('<RutEmisor>76123456-0</RutEmisor>', $envelopeXml);

        // Portal download endpoints work for owner company and return 404 for another company (anti-IDOR)
        $pdfResp = $this->actingAs($cliente)->get(route('portal.facturas.pdf', $dte33))->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $pdfResp->getContent());

        $this->actingAs($cliente)->get(route('portal.facturas.xml', $dte33))->assertOk();

        $otherCompany = Company::create([
            'rut_norm' => '765432103',
            'rut_display' => '76.543.210-3',
            'business_name' => 'Otra Empresa SpA',
            'business_activity' => 'Obras',
            'status' => CompanyStatus::Activa,
            'contact_name' => 'Luis',
            'contact_email' => 'luis@otra.cl',
            'contact_phone' => '+56911111111',
            'billing_address' => 'Calle 1',
            'dispatch_address' => 'Calle 1',
            'region' => 'RM',
            'commune' => 'Santiago',
        ]);
        $deptOther = Department::create(['company_id' => $otherCompany->id, 'name' => 'Admin', 'is_active' => true]);
        $userOther = User::create([
            'name' => 'Luis',
            'email' => 'luis@otra.cl',
            'password' => 'password',
            'active_company_id' => $otherCompany->id,
        ]);
        Membership::create([
            'company_id' => $otherCompany->id,
            'user_id' => $userOther->id,
            'department_id' => $deptOther->id,
            'invited_email' => $userOther->email,
            'role' => CompanyMemberRole::AdministradorEmpresa,
            'can_view_prices' => true,
            'status' => 'activa',
            'accepted_at' => now(),
        ]);

        $this->actingAs($userOther)->get(route('portal.facturas.pdf', $dte33))->assertNotFound();
        $this->actingAs($userOther)->get(route('portal.facturas.xml', $dte33))->assertNotFound();

        // 6. Issue Electronic Credit Note (DTE 61) referencing DTE 33 + execute Transbank SDK Refund
        $nc61 = $sii->issueCreditNote($dte33, codRef: 1, reason: 'Anula factura por devolucion');
        $this->assertSame(61, $nc61->dte_type);
        $this->assertSame('1', $nc61->folio);
        $this->assertSame('anulado_nc', $dte33->fresh()->sii_status);

        $ncXml = (string) Storage::disk('local')->get($nc61->private_xml_path);
        $this->assertStringContainsString('<TipoDTE>61</TipoDTE>', $ncXml);
        $this->assertStringContainsString('<TpoDocRef>33</TpoDocRef>', $ncXml);
        $this->assertStringContainsString('<CodRef>1</CodRef>', $ncXml);

        $refundRes = app(PaymentGateway::class)->refundTransaction('tbk-sdk-token-001', $order->total);
        $this->assertSame('NULLIFIED', $refundRes['type']);
    }

    public function test_webpay_aborted_form_marks_payment_aborted_cleanly(): void
    {
        $order = Order::create([
            'status' => OrderStatus::PendientePago,
            'payment_status' => 'pendiente',
            'customer_type' => 'persona',
            'customer_name' => 'Cliente Aborto',
            'customer_email' => 'aborto@ejemplo.cl',
            'delivery_method' => 'retiro',
            'subtotal' => 50000,
            'tax' => 9500,
            'shipping_cost' => 0,
            'total' => 59500,
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'gateway' => 'webpay_plus',
            'status' => 'initiated',
            'amount' => 59500,
            'token' => 'tbk-abort-token-99',
            'buy_order' => $order->number,
        ]);

        $this->post(route('checkout.webpay.return'), [
            'TBK_TOKEN' => 'tbk-abort-token-99',
            'TBK_ORDEN_COMPRA' => $order->number,
            'TBK_ID_SESION' => 'SES-99',
        ])->assertRedirect(route('checkout.confirmacion', $order));

        $this->assertSame('aborted', $payment->fresh()->status);
        $this->assertSame(OrderStatus::PendientePago, $order->fresh()->status);
    }

    private function buildTestCafXml(
        string $rut,
        string $razonSocial,
        int $dteType,
        int $desde,
        int $hasta,
        string $privateKeyPem,
        string $publicKeyPem,
    ): string {
        $fa = now()->format('Y-m-d');

        return <<<XML
<?xml version="1.0" encoding="ISO-8859-1"?>
<AUTORIZACION>
  <CAF version="1.0">
    <DA>
      <RE>{$rut}</RE>
      <RS>{$razonSocial}</RS>
      <TD>{$dteType}</TD>
      <RNG>
        <D>{$desde}</D>
        <H>{$hasta}</H>
      </RNG>
      <FA>{$fa}</FA>
      <RSAPK>
        <M>bGlicmVkdGUtY2FmLW1vZHVsdXM=</M>
        <E>bGlicmVkdGUtY2FmLWV4cG9uZW50</E>
      </RSAPK>
      <IDK>666</IDK>
    </DA>
    <FRMA algoritmo="SHA1withRSA">bGlicmVkdGUtY2FmLXNpZ25hdHVyZQ==</FRMA>
  </CAF>
  <RSASK>{$privateKeyPem}</RSASK>
  <RSAPUBK>{$publicKeyPem}</RSAPUBK>
</AUTORIZACION>
XML;
    }
}
