<?php

namespace App\Services\SupplierImport\Purity;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\Supplier;
use App\Models\SupplierImportBatch;
use App\Models\SupplierOffer;
use App\Services\SupplierImportPipeline;
use App\Support\ProductAttributeVisibility;
use Throwable;

/**
 * Importa la lista mayorista de Purity Eco en borrador.
 *
 * Cada SKU se vende por el empaque que entrega el proveedor. Se crean dos
 * ofertas por producto: precio detalle (MOQ 1) y precio mayorista (MOQ según
 * la condición de la planilla), de modo que el comparador elija según cantidad.
 */
final class PurityCatalogImporter
{
    private const VAT_RATE = 19.0;

    private const SUPPLIER_BRAND = 'Purity Eco';

    private const COST_SOURCE = 'lista_purity_2026_12';

    public function __construct(
        private readonly SupplierImportPipeline $pipeline,
        private readonly PurityPackaging $packaging,
        private readonly PurityCategory $categories,
    ) {}

    public function import(string $path, Supplier $supplier, bool $publish = false, int $limit = 0, ?int $userId = null): SupplierImportBatch
    {
        $batch = SupplierImportBatch::create([
            'supplier_id' => $supplier->id,
            'user_id' => $userId,
            'filename' => basename($path),
            'status' => 'running',
        ]);

        try {
            $rows = (new PurityPriceWorkbook($path))->rows();

            if ($limit > 0) {
                $rows = array_slice($rows, 0, $limit);
            }

            [$payloads, $errors] = $this->buildPayloads($rows, $publish);
            $stats = $this->pipeline->importBatch($supplier, $payloads);
            $this->attachAttributes($payloads, $supplier);

            if (! $publish) {
                $this->deactivateExclusiveProducts($supplier);
            }

            $batch->update([
                'status' => 'completed',
                'total_rows' => count($rows),
                'valid_rows' => count($rows) - count($errors),
                'rejected_rows' => count($errors),
                'imported_products' => $stats['created_masters'],
                'imported_offers' => $stats['created_offers'] + $stats['updated_offers'],
                'media_count' => 0,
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
    private function buildPayloads(array $rows, bool $publish): array
    {
        $payloads = [];
        $errors = [];
        $seen = [];

        foreach ($rows as $row) {
            $code = trim((string) $row['code']);
            $name = $this->displayName((string) $row['name'], $row['variant']);

            if ($code === '' || $name === '') {
                $errors[] = ['code' => $code, 'reason' => 'Código o nombre vacío'];

                continue;
            }

            if (isset($seen[$code])) {
                $errors[] = ['code' => $code, 'reason' => 'Código duplicado en el archivo'];

                continue;
            }

            $detailNet = $this->netPrice((float) $row['detail_price']);

            if ($detailNet <= 0) {
                $errors[] = ['code' => $code, 'reason' => 'Precio detalle inválido'];

                continue;
            }

            $seen[$code] = true;
            $wholesaleNet = min($detailNet, $this->netPrice((float) $row['wholesale_price']));
            $packaging = $this->packaging->normalize($name, (int) $row['pack_units'], (int) $row['box_units']);
            $category = $this->categories->forName($name);
            $unit = $packaging['pack_factor'] > 1 ? 'paquete' : 'unidad';
            $moq = $this->packaging->wholesaleMoq((string) $row['wholesale_condition'], $packaging['packs_per_box']);
            $attributes = $this->attributes($row, $category, $packaging['pack_factor'], $detailNet, $wholesaleNet);
            $shared = [
                'name' => $name,
                'brand' => self::SUPPLIER_BRAND,
                'category' => $category,
                'mpn' => $code,
                'unit' => $unit,
                'pack_factor' => $packaging['pack_factor'],
                'list_cost' => $detailNet,
                'stock_qty' => null,
                'stock_status' => 'desconocido',
                'location' => 'RM',
                'is_active' => $publish,
                'attributes' => $attributes,
            ];

            $payloads[] = array_merge($shared, [
                'external_sku' => $code,
                'net_cost' => $detailNet,
                'discount_percent' => 0.0,
                'discount_condition' => 'detalle',
                'moq' => 1,
                'cost_notes' => 'Precio detalle 2026 con IVA incluido, convertido a neto (÷1,19). Venta por empaque.',
            ]);

            if ($wholesaleNet < $detailNet && $moq > 1) {
                $payloads[] = array_merge($shared, [
                    'external_sku' => $code.'-MAY',
                    'net_cost' => $wholesaleNet,
                    'discount_percent' => round((1 - ($wholesaleNet / $detailNet)) * 100, 2),
                    'discount_condition' => 'mayorista',
                    'moq' => $moq,
                    'cost_notes' => mb_substr(
                        'Precio mayorista 2026 con IVA incluido, convertido a neto (÷1,19). '
                        .'MOQ '.$moq.' empaques según condición: '.$row['wholesale_condition'].'.',
                        0,
                        255
                    ),
                ]);
            }
        }

        return [$payloads, $errors];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<array{name: string, value: string}>
     */
    private function attributes(array $row, string $category, int $packFactor, int $detailNet, int $wholesaleNet): array
    {
        $attributes = [
            ['name' => 'Empaque Purity', 'value' => $packFactor.' unidades'],
            ['name' => 'Unidades por caja', 'value' => (string) max(0, (int) $row['box_units'])],
            ['name' => 'Condición mayorista', 'value' => (string) $row['wholesale_condition']],
            ['name' => 'Precio detalle neto', 'value' => '$'.number_format($detailNet, 0, ',', '.'), 'is_public' => false],
            ['name' => 'Precio mayorista neto', 'value' => '$'.number_format($wholesaleNet, 0, ',', '.'), 'is_public' => false],
            ['name' => 'Categoría Purity', 'value' => $category, 'is_public' => false],
        ];

        if (($row['observation'] ?? null) !== null) {
            $observation = (string) $row['observation'];

            if ($this->observationAppliesToVariant($observation, $row['variant'] ?? null)) {
                $attributes[] = ['name' => 'Observación Purity', 'value' => $observation, 'is_public' => false];
            }
        }

        return $attributes;
    }

    /**
     * "SIN STOCK TALLA M Y L" no debe marcar la talla S.
     */
    private function observationAppliesToVariant(string $observation, ?string $variant): bool
    {
        if ($variant === null || mb_stripos($observation, 'talla') === false) {
            return true;
        }

        return preg_match('/\btalla\s+'.preg_quote($variant, '/').'\b/iu', $observation) === 1
            || preg_match('/\by\s+'.preg_quote($variant, '/').'\b/iu', $observation) === 1;
    }

    private function netPrice(float $gross): int
    {
        return (int) round($gross / (1 + self::VAT_RATE / 100));
    }

    private function displayName(string $name, ?string $variant): string
    {
        $name = (string) preg_replace('/tallas?\s*:?\s*[SMLXL\s\/,]+$/iu', '', $name);
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        return $variant ? $name.' Talla '.$variant : $name;
    }

    /**
     * @param  list<array<string, mixed>>  $payloads
     */
    private function attachAttributes(array $payloads, Supplier $supplier): void
    {
        $offers = SupplierOffer::query()
            ->with('product')
            ->where('supplier_id', $supplier->id)
            ->get()
            ->keyBy('external_sku');

        foreach ($payloads as $payload) {
            $product = $offers->get($payload['external_sku'])?->product;

            if (! $product) {
                continue;
            }

            $names = array_column($payload['attributes'] ?? [], 'name');

            if (! in_array('Observación Purity', $names, true)) {
                ProductAttribute::query()
                    ->where('product_id', $product->id)
                    ->where('name', 'Observación Purity')
                    ->delete();
            }

            foreach (($payload['attributes'] ?? []) as $index => $attribute) {
                ProductAttribute::updateOrCreate(
                    ['product_id' => $product->id, 'name' => $attribute['name']],
                    [
                        'value' => $attribute['value'],
                        'is_public' => ProductAttributeVisibility::isPublic($attribute['name'], $attribute['value'])
                            && ($attribute['is_public'] ?? true),
                        'sort_order' => 300 + $index,
                    ],
                );
            }
        }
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
