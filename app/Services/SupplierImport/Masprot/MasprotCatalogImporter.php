<?php

namespace App\Services\SupplierImport\Masprot;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\Supplier;
use App\Models\SupplierImportBatch;
use App\Models\SupplierOffer;
use App\Services\SupplierImportPipeline;
use App\Support\ProductAttributeVisibility;
use Throwable;

/**
 * Importa MASPROT como borrador con costo mixto:
 * cotización 1/12 cuando existe y PAR x 0,65 (junio) como referencia.
 */
final class MasprotCatalogImporter
{
    private const PAR_DISCOUNT = 35.0;

    public function __construct(
        private readonly SupplierImportPipeline $pipeline,
        private readonly MasprotPackaging $packaging,
    ) {}

    public function import(string $path, Supplier $supplier, int $limit = 0, ?int $userId = null): SupplierImportBatch
    {
        $batch = SupplierImportBatch::create([
            'supplier_id' => $supplier->id,
            'user_id' => $userId,
            'filename' => basename($path),
            'status' => 'running',
        ]);

        try {
            $rows = $this->rows($path);

            if ($limit > 0) {
                $rows = array_slice($rows, 0, $limit);
            }

            [$payloads, $errors] = $this->validate($rows);
            $stats = $this->pipeline->importBatch($supplier, $payloads);
            $this->attachAttributes($payloads, $supplier);
            $this->deactivateExclusiveProducts($supplier);

            $batch->update([
                'status' => 'completed',
                'total_rows' => count($rows),
                'valid_rows' => count($payloads),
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
     * @return list<array{code: string, name: string, par_price: float, net_price: ?float, unit: string, category: string, quoted_cost: ?float, quote_sku: ?string, family: ?string, observation: ?string}>
     */
    private function rows(string $path): array
    {
        $valorized = (new MasprotValorizedWorkbook($path))->rows();

        if ($valorized !== []) {
            $rows = [];

            foreach ($valorized as $row) {
                $unit = str_contains(mb_strtolower($row['unit']), 'par') ? 'par' : 'unidad';

                $rows[$row['code']] = [
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'par_price' => $row['list_price'],
                    'net_price' => $row['base_cost'],
                    'unit' => $unit,
                    'category' => $this->category($row['name']),
                    'quoted_cost' => $row['quoted_cost'],
                    'quote_sku' => $row['quote_sku'] !== '' ? $row['quote_sku'] : null,
                    'family' => $row['family'] !== '' ? $row['family'] : null,
                    'observation' => $row['observation'] !== '' ? $row['observation'] : null,
                ];
            }

            return array_values($rows);
        }

        $rows = [];

        foreach ((new MasprotParWorkbook($path))->rows() as $row) {
            $rows[$row['code']] = [
                'code' => $row['code'],
                'name' => $row['name'],
                'par_price' => $row['par_price'],
                'net_price' => $row['net_price'],
                'unit' => $this->isPair($row['name']) ? 'par' : 'unidad',
                'category' => $this->category($row['name']),
                'quoted_cost' => null,
                'quote_sku' => null,
                'family' => null,
                'observation' => null,
            ];
        }

        $extras = json_decode((string) file_get_contents(resource_path('data/masprot-extra-products.json')), true) ?: [];

        foreach ($extras as $extra) {
            $code = (string) ($extra['code'] ?? '');

            if ($code === '' || isset($rows[$code])) {
                continue;
            }

            $rows[$code] = [
                'code' => $code,
                'name' => (string) ($extra['name'] ?? ''),
                'par_price' => (float) ($extra['price'] ?? 0),
                'net_price' => null,
                'unit' => (string) ($extra['unit'] ?? 'unidad'),
                'category' => (string) ($extra['category'] ?? 'Accesorios'),
                'quoted_cost' => null,
                'quote_sku' => null,
                'family' => null,
                'observation' => null,
            ];
        }

        return array_values($rows);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    private function validate(array $rows): array
    {
        $quotes = json_decode((string) file_get_contents(resource_path('data/masprot-quote-2026-12-01.json')), true) ?: [];
        $payloads = [];
        $errors = [];

        foreach ($rows as $row) {
            $code = (string) $row['code'];
            $name = trim((string) $row['name']);
            $par = (float) $row['par_price'];
            $quoted = $row['quoted_cost'] ?? (isset($quotes[$code]) ? (float) $quotes[$code] : null);

            if ($code === '' || $name === '' || ($par <= 0 && $quoted === null)) {
                $errors[] = ['code' => $code, 'reason' => 'Código, nombre o precio inválido'];

                continue;
            }

            $observation = trim((string) ($row['observation'] ?? ''));

            if ($quoted !== null) {
                $netCost = (int) round($quoted);
                $discountPercent = 0.0;
                $condition = 'cotizacion';
                $source = 'cotizacion_366481_2026-12-01';
                $validFrom = '2026-12-01';
                $validUntil = '2026-12-02';
                $quoteSku = $row['quote_sku'] ? " SKU {$row['quote_sku']}." : '';
                $notes = 'Cotización 366481 01-12-2026;'.$quoteSku.' 0% descuento adicional; válida 02-12-2026.';
            } else {
                $netCost = (int) round($row['net_price'] ?? ($par * (1 - self::PAR_DISCOUNT / 100)));
                $discountPercent = self::PAR_DISCOUNT;
                $condition = 'par35';
                $source = 'lista_junio_2026_par35';
                $validFrom = '2026-06-01';
                $validUntil = null;
                $notes = 'Referencia junio 2026 (PAR x 0,65); pendiente costo vigente 1/12.';
            }

            if ($observation !== '') {
                $notes .= ' '.$observation;
            }

            $packFactor = $this->packaging->unitsFor($name);

            $attributes = [
                ['name' => 'Embalaje MASPROT', 'value' => (string) $packFactor],
            ];

            if (($row['family'] ?? null) !== null) {
                $attributes[] = ['name' => 'Familia MASPROT', 'value' => (string) $row['family']];
            }

            $payloads[] = [
                'external_sku' => $code,
                'name' => $name,
                'brand' => 'MASPROT',
                'category' => $row['category'],
                'mpn' => $code,
                'unit' => $row['unit'],
                'pack_factor' => $packFactor,
                'net_cost' => $netCost,
                'list_cost' => $par > 0 ? (int) round($par) : null,
                'discount_percent' => $discountPercent,
                'discount_condition' => $condition,
                'cost_source' => $source,
                'cost_valid_from' => $validFrom,
                'cost_valid_until' => $validUntil,
                'cost_notes' => mb_substr($notes, 0, 255),
                'stock_qty' => null,
                'stock_status' => 'desconocido',
                'moq' => 1,
                'location' => 'RM',
                'is_active' => false,
                'attributes' => $attributes,
            ];
        }

        return [$payloads, $errors];
    }

    private function isPair(string $name): bool
    {
        return preg_match('/^\s*PAR\b/i', $name) === 1
            || str_contains(mb_strtoupper($name), 'VALOR DE PAR');
    }

    private function category(string $name): string
    {
        $name = mb_strtoupper($name);

        return match (true) {
            str_contains($name, 'FILTRO') => 'Filtros',
            str_contains($name, 'RESPIRADOR'), str_contains($name, 'FULL FACE') => 'Respiratoria',
            str_contains($name, 'CASCO'), str_contains($name, 'CONCHA'), str_contains($name, 'LUMINER'), str_contains($name, 'GOLD') => 'Protección cabeza',
            str_contains($name, 'AUDITIVO'), str_contains($name, 'ALMOHADILLA'), str_contains($name, 'ESPUMA'), str_contains($name, 'FONO') => 'Protección auditiva',
            default => 'Accesorios',
        };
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

            foreach (($payload['attributes'] ?? []) as $index => $attribute) {
                ProductAttribute::updateOrCreate(
                    ['product_id' => $product->id, 'name' => $attribute['name']],
                    [
                        'value' => $attribute['value'],
                        'is_public' => ProductAttributeVisibility::isPublic($attribute['name'], $attribute['value'])
                            && ($attribute['is_public'] ?? true),
                        'sort_order' => 200 + $index,
                    ],
                );
            }
        }
    }
}
