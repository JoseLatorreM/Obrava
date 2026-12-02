<?php

namespace Tests\Feature;

use App\Models\ApiSource;
use App\Models\Product;
use App\Services\ProductSync\ProductSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_mock_connector_syncs_catalog_and_records_sync_run(): void
    {
        $source = ApiSource::create([
            'name' => 'Mock OBRAVA',
            'driver' => 'mock',
            'auth_type' => 'none',
            'is_active' => true,
        ]);

        $run = app(ProductSyncService::class)->syncCatalog($source);

        $this->assertSame('completed', $run->status);
        $this->assertSame(10, Product::where('api_source_id', $source->id)->count());
        $this->assertSame(10, $run->stats['created']);

        // Second run should detect no changes via content_hash.
        $secondRun = app(ProductSyncService::class)->syncCatalog($source);
        $this->assertSame(0, $secondRun->stats['created']);
        $this->assertSame(0, $secondRun->stats['updated']);
        $this->assertSame(10, $secondRun->stats['unchanged']);
    }

    public function test_generic_rest_connector_maps_fields_respects_locks_and_unpublishes_missing(): void
    {
        $source = ApiSource::create([
            'name' => 'Proveedor REST',
            'driver' => 'rest',
            'base_url' => 'https://api.proveedor.test',
            'auth_type' => 'bearer',
            'credentials' => ['token' => 'secret-token'],
            'settings' => [
                'products_endpoint' => '/v1/items',
                'products_items_path' => 'results',
                'price_includes_tax' => false,
                'tax_rate' => 19,
                'margin_percent' => 10,
                'product_map' => [
                    'external_id' => 'codigo',
                    'sku' => 'sku_code',
                    'name' => 'titulo',
                    'price' => 'precio_neto',
                    'stock' => 'cantidad',
                ],
            ],
            'is_active' => true,
        ]);

        Http::fake([
            'https://api.proveedor.test/v1/items*' => Http::sequence()
                ->push([
                    'results' => [
                        ['codigo' => 'P1', 'sku_code' => 'SKU-1', 'titulo' => 'Taladro Industrial', 'precio_neto' => 100000, 'cantidad' => 12],
                        ['codigo' => 'P2', 'sku_code' => 'SKU-2', 'titulo' => 'Esmeril Angular', 'precio_neto' => 50000, 'cantidad' => 5],
                    ],
                ])
                ->push([
                    'results' => [
                        ['codigo' => 'P1', 'sku_code' => 'SKU-1', 'titulo' => 'Taladro Modificado API', 'precio_neto' => 120000, 'cantidad' => 8],
                    ],
                ]),
        ]);

        $service = app(ProductSyncService::class);
        $service->syncCatalog($source);

        $p1 = Product::where('external_id', 'P1')->firstOrFail();
        // 100000 * 1.19 * 1.10 = 130900
        $this->assertSame(130900, $p1->price);

        // Lock name locally and re-sync: name must be preserved, P2 must be deactivated.
        $p1->update(['name' => 'Taladro Editado Localmente', 'locked_fields' => ['name']]);

        $run2 = $service->syncCatalog($source);
        $p1->refresh();
        $p2 = Product::where('external_id', 'P2')->firstOrFail();

        $this->assertSame('Taladro Editado Localmente', $p1->name);
        $this->assertSame(8, $p1->stock);
        $this->assertFalse($p2->is_active);
        $this->assertSame(1, $run2->stats['deactivated']);
    }
}
