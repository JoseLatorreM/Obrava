<?php

namespace App\Services\ProductSync;

use App\Enums\ProductAvailability;
use App\Models\ApiSource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SyncRun;
use App\Support\ProductAttributeVisibility;
use Illuminate\Support\Facades\DB;

class ProductSyncService
{
    public function __construct(
        private readonly ConnectorFactory $factory,
    ) {}

    public function syncCatalog(ApiSource $source): SyncRun
    {
        $run = SyncRun::create([
            'api_source_id' => $source->id,
            'type' => 'catalog',
            'status' => 'running',
            'started_at' => now(),
        ]);

        $stats = [
            'categories_synced' => 0,
            'created' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'deactivated' => 0,
        ];

        try {
            $connector = $this->factory->make($source);

            $categoryMap = $this->syncCategories($source, $connector->fetchCategories(), $stats);

            $seenExternalIds = [];
            $page = 1;

            do {
                $batch = $connector->fetchProducts($page);

                foreach ($batch['items'] as $item) {
                    $externalId = (string) ($item['external_id'] ?? '');
                    if ($externalId === '') {
                        continue;
                    }

                    $seenExternalIds[] = $externalId;
                    $this->upsertProduct($source, $item, $categoryMap, $stats);
                }

                $page++;
            } while ($batch['has_more'] && $page <= 200);

            if ($seenExternalIds !== []) {
                $stats['deactivated'] = Product::query()
                    ->where('api_source_id', $source->id)
                    ->whereNotIn('external_id', $seenExternalIds)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            $source->update(['last_catalog_sync_at' => now()]);

            $run->update([
                'status' => 'completed',
                'stats' => $stats,
                'message' => sprintf(
                    'Catálogo sincronizado: %d creados, %d actualizados, %d sin cambios, %d despublicados.',
                    $stats['created'],
                    $stats['updated'],
                    $stats['unchanged'],
                    $stats['deactivated']
                ),
                'finished_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $run->update([
                'status' => 'failed',
                'stats' => $stats,
                'message' => $e->getMessage(),
                'finished_at' => now(),
            ]);
        }

        return $run;
    }

    public function syncStockAndPrices(ApiSource $source): SyncRun
    {
        $run = SyncRun::create([
            'api_source_id' => $source->id,
            'type' => 'stock',
            'status' => 'running',
            'started_at' => now(),
        ]);

        $stats = ['updated' => 0, 'unchanged' => 0];

        try {
            $connector = $this->factory->make($source);
            $products = Product::query()
                ->where('api_source_id', $source->id)
                ->whereNotNull('external_id')
                ->get()
                ->keyBy('external_id');

            $externalIds = $products->keys()->all();

            if ($externalIds !== []) {
                $updates = $connector->fetchStockAndPrices($externalIds);

                foreach ($updates as $externalId => $values) {
                    $product = $products->get((string) $externalId);
                    if (! $product) {
                        continue;
                    }

                    $payload = [];
                    if (isset($values['price']) && ! $product->isFieldLocked('price') && $product->price !== (int) $values['price']) {
                        $payload['price'] = (int) $values['price'];
                    }

                    if (array_key_exists('stock', $values) && ! $product->isFieldLocked('stock') && $product->stock !== $values['stock']) {
                        $payload['stock'] = $values['stock'];
                        $payload['availability'] = ProductAvailability::fromStock($values['stock'] === null ? null : (int) $values['stock'])->value;
                    }

                    if ($payload !== []) {
                        $payload['synced_at'] = now();
                        $product->update($payload);
                        $stats['updated']++;
                    } else {
                        $stats['unchanged']++;
                    }
                }
            }

            $source->update(['last_stock_sync_at' => now()]);

            $run->update([
                'status' => 'completed',
                'stats' => $stats,
                'message' => sprintf('Stock y precios actualizados: %d cambios, %d sin cambios.', $stats['updated'], $stats['unchanged']),
                'finished_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $run->update([
                'status' => 'failed',
                'stats' => $stats,
                'message' => $e->getMessage(),
                'finished_at' => now(),
            ]);
        }

        return $run;
    }

    /**
     * @param  array<int, array<string, mixed>>  $categories
     * @param  array<string, int>  $stats
     * @return array<string, int>
     */
    private function syncCategories(ApiSource $source, array $categories, array &$stats): array
    {
        $map = [];

        foreach ($categories as $index => $cat) {
            $externalId = (string) ($cat['external_id'] ?? '');
            if ($externalId === '') {
                continue;
            }

            $model = Category::updateOrCreate(
                [
                    'api_source_id' => $source->id,
                    'external_id' => $externalId,
                ],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'] ?? null,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                    'is_featured' => true,
                ]
            );

            $map[$externalId] = $model->id;
            $stats['categories_synced']++;
        }

        foreach ($categories as $cat) {
            $parentExternalId = $cat['parent_external_id'] ?? null;
            if ($parentExternalId && isset($map[$cat['external_id']], $map[$parentExternalId])) {
                Category::whereKey($map[$cat['external_id']])->update([
                    'parent_id' => $map[$parentExternalId],
                ]);
            }
        }

        return $map;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, int>  $categoryMap
     * @param  array<string, int>  $stats
     */
    private function upsertProduct(ApiSource $source, array $item, array $categoryMap, array &$stats): void
    {
        $hash = hash('sha256', (string) json_encode($item));

        $existing = Product::query()
            ->where('api_source_id', $source->id)
            ->where('external_id', $item['external_id'])
            ->first();

        if ($existing && $existing->content_hash === $hash && $existing->is_active) {
            $existing->update(['synced_at' => now()]);
            $stats['unchanged']++;

            return;
        }

        DB::transaction(function () use ($source, $item, $categoryMap, $hash, $existing, &$stats): void {
            $brandId = null;
            if (! empty($item['brand'])) {
                $brand = Brand::firstOrCreate(['name' => trim((string) $item['brand'])]);
                $brandId = $brand->id;
            }

            $categoryId = isset($item['category_external_id'])
                ? ($categoryMap[(string) $item['category_external_id']] ?? null)
                : null;

            $data = [
                'sku' => $item['sku'] ?? null,
                'name' => $item['name'],
                'short_description' => $item['short_description'] ?? null,
                'description' => $item['description'] ?? null,
                'price' => (int) ($item['price'] ?? 0),
                'stock' => array_key_exists('stock', $item) ? $item['stock'] : null,
                'availability' => ProductAvailability::fromStock(
                    array_key_exists('stock', $item) && $item['stock'] !== null ? (int) $item['stock'] : null
                )->value,
                'unit' => $item['unit'] ?? 'unidad',
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                'is_active' => true,
                'is_featured' => (bool) ($item['is_featured'] ?? false),
                'content_hash' => $hash,
                'synced_at' => now(),
            ];

            if ($existing) {
                foreach ($existing->locked_fields ?? [] as $lockedField) {
                    unset($data[$lockedField]);
                }

                $existing->update($data);
                $product = $existing;
                $stats['updated']++;
            } else {
                $product = Product::create(array_merge($data, [
                    'api_source_id' => $source->id,
                    'external_id' => $item['external_id'],
                ]));
                $stats['created']++;
            }

            if (isset($item['attributes']) && is_array($item['attributes']) && ! $product->isFieldLocked('attributes')) {
                $product->attributes()->delete();
                foreach ($item['attributes'] as $idx => $attr) {
                    if (is_array($attr) && isset($attr['name'], $attr['value'])) {
                        $attributeName = (string) $attr['name'];
                        $attributeValue = (string) $attr['value'];

                        $product->attributes()->create([
                            'name' => $attributeName,
                            'value' => $attributeValue,
                            'is_public' => ProductAttributeVisibility::isPublic($attributeName, $attributeValue)
                                && (bool) ($attr['is_public'] ?? true),
                            'sort_order' => $idx + 1,
                        ]);
                    }
                }
            }

            if (isset($item['images']) && is_array($item['images']) && $item['images'] !== [] && ! $product->isFieldLocked('images')) {
                $product->images()->delete();
                foreach ($item['images'] as $idx => $imageUrl) {
                    if (is_string($imageUrl) && $imageUrl !== '') {
                        $product->images()->create([
                            'source_url' => $imageUrl,
                            'sort_order' => $idx + 1,
                        ]);
                    }
                }
            }
        });
    }
}
