<?php

namespace Tests\Feature;

use App\Enums\CompanyMemberRole;
use App\Enums\CompanyStatus;
use App\Models\CatalogImport;
use App\Models\Company;
use App\Models\Department;
use App\Models\Membership;
use App\Models\Product;
use App\Models\SupplierOffer;
use App\Models\User;
use App\Services\Catalog\CompanyCatalogImportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CompanyCatalogUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_active_company_downloads_official_templates_previews_and_imports_xlsx_with_logistics(): void
    {
        $cliente = User::where('email', 'cliente@obrava.cl')->firstOrFail();

        // 1. Both official templates (.xlsx and .csv) download cleanly
        $this->actingAs($cliente)
            ->get(route('portal.mis-productos.template.csv'))
            ->assertOk()
            ->assertSee('sku_empresa;nombre_producto;categoria');

        $this->actingAs($cliente)
            ->get(route('portal.mis-productos.template.xlsx'))
            ->assertOk();

        // 2. Build a CSV with 2 valid rows + 1 row missing weight/dimensions
        $csvContent = implode("\r\n", [
            implode(';', CompanyCatalogImportService::TEMPLATE_HEADERS),
            'DEMO-SOLD-01;Soldadora Inverter 200A;Maquinaria;Krafter;ARC-200;;unidad;1;100000;10;1;2;7.80;44;22;34;SI;NO;SI;NO;Quilicura;Galpón Privado 99;IEC 60974;Soldadora ciclo pesado',
            'DEMO-QUIM-02;Desmoldante Industrial Tambor 20L;Consumibles;Sika;SIKA-20L;;balde;1;40000;25;2;1;21.50;32;32;38;NO;SI;NO;SI;San Bernardo;Bodega Sur 12;;Desmoldante para moldajes',
            'DEMO-INCOMPLETO;Producto sin medidas;Herramientas;Genérico;;;unidad;1;15000;5;1;1;;;;;NO;NO;SI;NO;Santiago;;;',
        ]);

        $tmpCsv = tempnam(sys_get_temp_dir(), 'cat_csv_').'.csv';
        file_put_contents($tmpCsv, $csvContent);

        $file = new UploadedFile($tmpCsv, 'catalogo_demo.csv', 'text/csv', null, true);

        $response = $this->actingAs($cliente)->post(route('portal.mis-productos.upload'), [
            'catalog_file' => $file,
        ]);

        @unlink($tmpCsv);

        $import = CatalogImport::latest('id')->firstOrFail();
        $response->assertRedirect(route('portal.mis-productos.preview', $import));

        $this->assertSame(3, $import->total_rows);
        $this->assertSame(2, $import->valid_rows);
        $this->assertSame(1, $import->invalid_rows);

        // Volumetric weight check: (44 * 22 * 34) / 4000 = 8.228 kg > 7.80 kg => billable = 8.228 kg
        $row1 = $import->preview_rows[0];
        $this->assertEqualsWithDelta(8.228, $row1['volumetric_weight_kg'], 0.001);
        $this->assertEqualsWithDelta(8.228, $row1['billable_weight_kg'], 0.001);

        // Preview page renders row-by-row details
        $this->actingAs($cliente)
            ->get(route('portal.mis-productos.preview', $import))
            ->assertOk()
            ->assertSee('DEMO-SOLD-01')
            ->assertSee('DEMO-INCOMPLETO');

        // 3. Commit valid rows -> publishes automatically with 20% OBRAVA margin (100.000 -> 125.000)
        $this->actingAs($cliente)
            ->post(route('portal.mis-productos.commit', $import))
            ->assertRedirect(route('portal.mis-productos.index'));

        $offer1 = SupplierOffer::where('external_sku', 'DEMO-SOLD-01')->firstOrFail();
        $this->assertFalse($offer1->needs_review);
        $this->assertNotNull($offer1->product);
        $this->assertSame(125000, $offer1->product->price);
        $this->assertTrue($offer1->product->is_fragile);

        // Public product page shows dispatch dimensions & commune, NEVER private origin_address or net_cost
        $publicHtml = $this->get(route('producto.show', $offer1->product->slug))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('44 × 22 × 34 cm', $publicHtml);
        $this->assertStringContainsString('8.228 kg', $publicHtml);
        $this->assertStringContainsString('Quilicura', $publicHtml);
        $this->assertStringNotContainsString('Galpón Privado 99', $publicHtml);
        $this->assertStringNotContainsString('100.000', $publicHtml);
    }

    public function test_individual_product_creation_anti_idor_and_pending_company_promotion(): void
    {
        $clienteA = User::where('email', 'cliente@obrava.cl')->firstOrFail();

        // 1. Create individual product via form
        $this->actingAs($clienteA)->post(route('portal.mis-productos.store'), [
            'external_sku' => 'IND-001',
            'name' => 'Generador Eléctrico Trifásico 10 kVA',
            'category' => 'Maquinaria',
            'brand' => 'Toyama',
            'mpn' => 'TG10000',
            'unit' => 'unidad',
            'pack_factor' => 1,
            'net_cost' => 600000,
            'stock_qty' => 4,
            'moq' => 1,
            'lead_time_days' => 3,
            'weight_kg' => 145.5,
            'length_cm' => 92,
            'width_cm' => 58,
            'height_cm' => 76,
            'is_fragile' => '1',
            'is_hazardous' => '0',
            'is_stackable' => '0',
            'requires_pallet_or_crane' => '1',
            'origin_region' => 'RM',
            'origin_commune' => 'Pudahuel',
            'origin_address' => 'Parque Enea Calle 5',
        ])->assertRedirect(route('portal.mis-productos.index'));

        $offerA = SupplierOffer::where('external_sku', 'IND-001')->firstOrFail();
        $this->assertTrue($offerA->requires_pallet_or_crane);
        $this->assertFalse($offerA->is_stackable);
        $this->assertSame(750000, $offerA->product->price);

        // 2. Unverified Company B cannot access Company A's offer (404), and its own uploads stay in review until verified
        $companyB = Company::create([
            'rut_norm' => '765432103',
            'rut_display' => '76.543.210-3',
            'business_name' => 'Ferretería Industrial Sur SpA',
            'business_activity' => 'Comercio industrial',
            'status' => CompanyStatus::PendienteVerificacion,
            'contact_name' => 'Carla',
            'contact_email' => 'carla@ferresur.cl',
            'contact_phone' => '+56999998888',
            'billing_address' => 'Av. Sur 50',
            'dispatch_address' => 'Av. Sur 50',
            'region' => 'RM',
            'commune' => 'Maipú',
        ]);
        $deptB = Department::create(['company_id' => $companyB->id, 'name' => 'Ventas', 'is_active' => true]);
        $userB = User::create([
            'name' => 'Carla',
            'email' => 'carla@ferresur.cl',
            'password' => 'password',
            'active_company_id' => $companyB->id,
        ]);
        Membership::create([
            'company_id' => $companyB->id,
            'user_id' => $userB->id,
            'department_id' => $deptB->id,
            'invited_email' => $userB->email,
            'role' => CompanyMemberRole::AdministradorEmpresa,
            'can_view_prices' => true,
            'status' => 'activa',
            'accepted_at' => now(),
        ]);

        // Anti-IDOR check
        $this->actingAs($userB)->get(route('portal.mis-productos.edit', $offerA))->assertNotFound();

        // Pending company uploads a valid product -> saved in needs_review = true
        $this->actingAs($userB)->post(route('portal.mis-productos.store'), [
            'external_sku' => 'SUR-PERNO-10',
            'name' => 'Caja Perno Hexagonal G8 M10x50 (100 u.)',
            'category' => 'Pernos y fijaciones',
            'brand' => 'Bollhoff',
            'unit' => 'caja',
            'net_cost' => 24000,
            'stock_qty' => 30,
            'lead_time_days' => 1,
            'weight_kg' => 6.2,
            'length_cm' => 24,
            'width_cm' => 18,
            'height_cm' => 14,
            'is_stackable' => '1',
            'origin_region' => 'RM',
            'origin_commune' => 'Maipú',
        ])->assertRedirect(route('portal.mis-productos.index'));

        $offerB = SupplierOffer::where('external_sku', 'SUR-PERNO-10')->firstOrFail();
        $this->assertTrue($offerB->needs_review);
        $this->assertNull($offerB->product_id);

        // When Admin verifies Company B, its pending valid offers automatically publish!
        $companyB->update(['status' => CompanyStatus::Activa]);
        $promoted = app(CompanyCatalogImportService::class)->promotePendingOffersOnCompanyActivation($companyB->fresh());

        $this->assertGreaterThanOrEqual(1, $promoted);
        $offerB->refresh();
        $this->assertFalse($offerB->needs_review);
        $this->assertNotNull($offerB->product_id);
        $this->assertSame(30000, Product::findOrFail($offerB->product_id)->price);
    }
}
