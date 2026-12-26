<?php

namespace App\Services\SupplierImport\Villar;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductImage;
use App\Models\Supplier;
use App\Models\SupplierImportBatch;
use App\Models\SupplierOffer;
use App\Services\SupplierImportPipeline;
use App\Support\CatalogTextSanitizer;
use App\Support\ProductAttributeVisibility;
use Throwable;

/**
 * Importa la lista Villar/O'Higgins como borrador.
 *
 * Aplica solo el 20% base confirmado. El 10% adicional por efectivo queda
 * registrado como pendiente para no duplicar ni asumir 30% vs 28%.
 */
final class VillarCatalogImporter
{
    private const BASE_DISCOUNT_PERCENT = 20.0;

    public function __construct(private readonly SupplierImportPipeline $pipeline) {}

    public function import(string $path, Supplier $supplier, bool $publish = false, int $limit = 0, ?int $userId = null): SupplierImportBatch
    {
        $batch = SupplierImportBatch::create([
            'supplier_id' => $supplier->id,
            'user_id' => $userId,
            'filename' => basename($path),
            'status' => 'running',
        ]);

        try {
            $rows = (new VillarCsvReader)->rows($path);

            if ($limit > 0) {
                $rows = array_slice($rows, 0, $limit);
            }

            [$payloads, $errors] = $this->validate($rows, $publish);
            $stats = $this->pipeline->importBatch($supplier, $payloads);
            $mediaCount = $this->attachImagesAndAttributes($payloads, $supplier);

            if (! $publish) {
                $this->deactivateExclusiveProducts($supplier);
            }

            $batch->update([
                'status' => 'completed',
                'total_rows' => count($rows),
                'valid_rows' => count($payloads),
                'rejected_rows' => count($errors),
                'imported_products' => $stats['created_masters'],
                'imported_offers' => $stats['created_offers'] + $stats['updated_offers'],
                'media_count' => $mediaCount,
                'stats' => $stats,
                'errors' => array_slice($errors, 0, 100),
                'imported_at' => now(),
            ]);
        } catch (Throwable $exception) {
            $batch->update([
                'status' => 'failed',
                'errors' => [$exception->getMessage()],
                'imported_at' => now(),
            ]);

            throw $exception;
        }

        return $batch->fresh();
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    private function validate(array $rows, bool $publish): array
    {
        $payloads = [];
        $errors = [];
        $seen = [];

        foreach ($rows as $row) {
            $sku = trim((string) $row['sku']);
            $name = trim((string) $row['name']);

            if ($sku === '' || $name === '') {
                $errors[] = ['sku' => $sku, 'reason' => 'SKU o nombre vacíos'];

                continue;
            }

            if (isset($seen[$sku])) {
                $errors[] = ['sku' => $sku, 'reason' => 'SKU duplicado en el archivo'];

                continue;
            }

            $listCost = (int) round((float) $row['list_price']);

            if ($listCost <= 0) {
                $errors[] = ['sku' => $sku, 'reason' => 'Precio de lista inválido'];

                continue;
            }

            $seen[$sku] = true;
            $netCost = (int) round($listCost * (1 - self::BASE_DISCOUNT_PERCENT / 100));

            $attributes = array_values(array_map(
                static fn (array $attribute): array => [
                    'name' => CatalogTextSanitizer::cleanName($attribute['name']),
                    'value' => mb_substr(CatalogTextSanitizer::cleanName($attribute['value']), 0, 255),
                    'is_public' => $attribute['is_public'],
                ],
                array_filter([
                    ['name' => 'Categorías Villar', 'value' => (string) $row['categories'], 'is_public' => false],
                    ['name' => 'Estado comercial Villar', 'value' => (string) ($row['estado_comercial'] ?? ''), 'is_public' => false],
                    ['name' => 'Stock Enea', 'value' => (string) $row['stock_enea'], 'is_public' => false],
                    ['name' => 'Stock Alameda', 'value' => (string) $row['stock_alameda'], 'is_public' => false],
                    ['name' => 'URL Villar', 'value' => (string) ($row['url'] ?? ''), 'is_public' => false],
                    ['name' => 'Ficha Villar', 'value' => (string) ($row['ficha'] ?? ''), 'is_public' => false],
                ], static fn (array $attribute): bool => trim((string) $attribute['value']) !== ''),
            ));

            $payloads[] = [
                'external_sku' => $sku,
                'name' => CatalogTextSanitizer::cleanName($name),
                'description' => CatalogTextSanitizer::clean($row['description'] ?: null),
                'brand' => $row['brand'] ?: 'Hermanos Villar',
                'category' => $row['category'] ?: 'Hermanos Villar',
                'mpn' => $row['mpn'],
                'gtin' => $row['gtin'],
                'unit' => 'unidad',
                'net_cost' => $netCost,
                'list_cost' => $listCost,
                'discount_percent' => self::BASE_DISCOUNT_PERCENT,
                'discount_condition' => 'base',
                'cost_source' => 'lista_2026_11_27',
                'cost_valid_from' => $row['fecha_corte'] ?: '2026-11-27',
                'cost_notes' => 'Precio neto asumido; 10% contado pendiente (30% aditivo vs 28% sucesivo).',
                'stock_qty' => (int) $row['stock_total'],
                'stock_status' => 'informado',
                'moq' => 1,
                'location' => 'RM',
                'is_active' => $publish,
                'attributes' => $attributes,
                'image_url' => $row['image'],
            ];
        }

        return [$payloads, $errors];
    }

    /**
     * @param  list<array<string, mixed>>  $payloads
     */
    private function attachImagesAndAttributes(array $payloads, Supplier $supplier): int
    {
        $offers = SupplierOffer::query()
            ->with('product')
            ->where('supplier_id', $supplier->id)
            ->get()
            ->keyBy('external_sku');

        $count = 0;

        foreach ($payloads as $payload) {
            $offer = $offers->get($payload['external_sku']);
            $product = $offer?->product;

            if (! $product) {
                continue;
            }

            if (($payload['image_url'] ?? null) !== null) {
                ProductImage::firstOrCreate(
                    ['product_id' => $product->id, 'source_url' => $payload['image_url']],
                    ['sort_order' => 0],
                );
                Product::whereKey($product->id)->update(['has_authorized_image' => true]);
                $count++;
            }

            foreach (($payload['attributes'] ?? []) as $index => $attribute) {
                ProductAttribute::updateOrCreate(
                    ['product_id' => $product->id, 'name' => $attribute['name']],
                    [
                        'value' => $attribute['value'],
                        'is_public' => ProductAttributeVisibility::isPublic($attribute['name'], $attribute['value'])
                            && ($attribute['is_public'] ?? true),
                        'sort_order' => 100 + $index,
                    ],
                );
            }
        }

        return $count;
    }

    private function deactivateExclusiveProducts(Supplier $supplier): void
    {
        $productIds = SupplierOffer::query()
            ->where('supplier_id', $supplier->id)
            ->whereNotNull('product_id')
            ->pluck('product_id')
            ->unique();

        Product::query()
            ->whereIn('id', $productIds)
            ->whereDoesntHave('offers', fn ($query) => $query->where('supplier_id', '!=', $supplier->id))
            ->update(['is_active' => false]);
    }
}
