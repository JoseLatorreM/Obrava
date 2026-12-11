<?php

namespace App\Services\SupplierImport\Segma;

use App\Enums\OfferStockStatus;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductImage;
use App\Models\Supplier;
use App\Models\SupplierImportBatch;
use App\Models\SupplierOffer;
use App\Services\OfferComparator;
use App\Services\PricingEngine;
use App\Services\SupplierImportPipeline;
use App\Support\ProductAttributeVisibility;
use Throwable;

/**
 * Importa la lista SEGMA: valida costos/stock, publica ofertas y enriquece
 * fotos y documentos desde la página de cada producto.
 */
final class SegmaCatalogImporter
{
    public function __construct(
        private readonly SupplierImportPipeline $pipeline,
        private readonly SegmaProductPageScraper $scraper,
        private readonly PricingEngine $pricing,
        private readonly OfferComparator $comparator,
    ) {}

    public function import(string $path, Supplier $supplier, bool $withMedia = true, ?int $userId = null): SupplierImportBatch
    {
        $batch = SupplierImportBatch::create([
            'supplier_id' => $supplier->id,
            'user_id' => $userId,
            'filename' => basename($path),
            'status' => 'running',
        ]);

        try {
            $rows = (new SegmaWorkbook($path))->rows();
            [$payloads, $errors] = $this->validate($rows);

            $stats = $this->pipeline->importBatch($supplier, $payloads);
            $this->publishReferencePrices($supplier);
            $media = $withMedia ? $this->enrichMedia($payloads, $supplier) : ['count' => 0, 'errors' => []];

            $batch->update([
                'status' => 'completed',
                'total_rows' => count($rows),
                'valid_rows' => count($payloads),
                'rejected_rows' => count($errors),
                'imported_products' => $stats['created_masters'],
                'imported_offers' => $stats['created_offers'] + $stats['updated_offers'],
                'media_count' => $media['count'],
                'stats' => $stats,
                'errors' => array_slice([...$errors, ...$media['errors']], 0, 100),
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
     * @param  list<array{row: int, sku: string, name: string, material: string, hardware: string, price: float, family: string, classification: string, url: ?string}>  $rows
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    private function validate(array $rows): array
    {
        $payloads = [];
        $errors = [];
        $seen = [];

        foreach ($rows as $row) {
            $sku = trim($row['sku']);
            $name = trim($row['name']);

            if ($sku === '' || $name === '') {
                $errors[] = ['row' => $row['row'], 'sku' => $sku, 'reason' => 'SKU o descripción vacíos'];

                continue;
            }

            if (isset($seen[$sku])) {
                $errors[] = ['row' => $row['row'], 'sku' => $sku, 'reason' => 'SKU duplicado en el archivo'];

                continue;
            }

            if ($row['price'] <= 0) {
                $errors[] = ['row' => $row['row'], 'sku' => $sku, 'reason' => 'Costo cero o inválido (excluido)'];

                continue;
            }

            $seen[$sku] = true;

            $attributes = array_values(array_filter([
                ['name' => 'Material', 'value' => $row['material']],
                ['name' => 'Herraje', 'value' => $row['hardware']],
                ['name' => 'Clasificación SEGMA', 'value' => $row['classification'], 'is_public' => false],
                ['name' => 'Ficha SEGMA', 'value' => (string) $row['url'], 'is_public' => false],
            ], static fn (array $attribute): bool => trim((string) $attribute['value']) !== ''));

            $payloads[] = [
                'external_sku' => $sku,
                'name' => $name,
                'brand' => 'SEGMA',
                'category' => $row['family'] ?: 'Seguridad en altura',
                'unit' => 'unidad',
                'net_cost' => (int) round($row['price']),
                'stock_qty' => null,
                'stock_status' => OfferStockStatus::Desconocido->value,
                'moq' => 1,
                'location' => 'RM',
                'attributes' => $attributes,
                'product_url' => $row['url'],
            ];
        }

        return [$payloads, $errors];
    }

    /**
     * Publica un precio referencial cuando no hay stock confirmado suficiente.
     * No habilita auto-cotización: la oferta sigue con stock "desconocido".
     */
    private function publishReferencePrices(Supplier $supplier): void
    {
        $offers = SupplierOffer::query()
            ->with('product')
            ->where('supplier_id', $supplier->id)
            ->whereNotNull('product_id')
            ->orderBy('net_cost')
            ->get()
            ->groupBy('product_id');

        foreach ($offers as $group) {
            $product = $group->first()?->product;
            $offer = $group->sortBy('net_cost')->first();

            if (! $product || ! $offer) {
                continue;
            }

            if ($this->comparator->compare($product, 1)['best_offer'] !== null) {
                continue;
            }

            try {
                $calc = $this->pricing->calculateLine(
                    unitCostNet: $offer->net_cost,
                    quantity: 1,
                    product: $product,
                    offer: $offer,
                );

                $product->update(['price' => $calc['unit_net_price'], 'synced_at' => now()]);
            } catch (Throwable) {
                continue;
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $payloads
     * @return array{count: int, errors: list<array<string, mixed>>}
     */
    private function enrichMedia(array $payloads, Supplier $supplier): array
    {
        $count = 0;
        $errors = [];

        foreach ($payloads as $payload) {
            $url = (string) ($payload['product_url'] ?? '');

            if ($url === '') {
                continue;
            }

            usleep(250000);

            try {
                $media = $this->scraper->scrape($url, (string) $payload['external_sku'], (string) $payload['name']);
                $offer = SupplierOffer::query()
                    ->where('supplier_id', $supplier->id)
                    ->where('external_sku', $payload['external_sku'])
                    ->where('location', 'RM')
                    ->first();

                $product = $offer?->product;

                if (! $product) {
                    continue;
                }

                $count += $this->attachMedia($product->id, $media, $payload['attributes'] ?? []);
            } catch (Throwable $exception) {
                $errors[] = [
                    'sku' => $payload['external_sku'],
                    'reason' => 'Multimedia: '.$exception->getMessage(),
                ];
            }
        }

        return ['count' => $count, 'errors' => $errors];
    }

    /**
     * @param  array{image: ?string, documents: list<string>}  $media
     * @param  list<array{name: string, value: string}>  $attributes
     */
    private function attachMedia(int $productId, array $media, array $attributes): int
    {
        $count = 0;

        foreach ($attributes as $index => $attribute) {
            ProductAttribute::updateOrCreate(
                ['product_id' => $productId, 'name' => $attribute['name']],
                [
                    'value' => $attribute['value'],
                    'is_public' => ProductAttributeVisibility::isPublic($attribute['name'], $attribute['value'])
                        && ($attribute['is_public'] ?? true),
                    'sort_order' => $index + 1,
                ],
            );
            $count++;
        }

        if ($media['image'] !== null) {
            ProductImage::firstOrCreate(
                ['product_id' => $productId, 'source_url' => $media['image']],
                ['sort_order' => 0],
            );
            Product::whereKey($productId)->update(['has_authorized_image' => true]);
            $count++;
        }

        foreach (array_values($media['documents']) as $index => $document) {
            ProductAttribute::updateOrCreate(
                ['product_id' => $productId, 'name' => 'Documento SEGMA '.($index + 1)],
                ['value' => $document, 'sort_order' => 20 + $index],
            );
            $count++;
        }

        return $count;
    }
}
