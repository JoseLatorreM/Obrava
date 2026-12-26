<?php

namespace App\Services;

use App\Enums\OfferStockStatus;
use App\Enums\ProductAvailability;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;
use App\Services\Taxonomy\TaxonomyV43Resolver;
use App\Support\CatalogTextSanitizer;
use App\Support\ProductAttributeVisibility;
use Illuminate\Support\Facades\DB;

class SupplierImportPipeline
{
    public function __construct(
        private readonly PricingEngine $pricing,
        private readonly OfferComparator $comparator,
        private readonly TaxonomyV43Resolver $categories,
    ) {}

    /**
     * Idempotent 5-stage import pipeline: Obtener -> Validar -> Normalizar -> Homologar -> Publicar.
     * - Reimporting the same batch creates 0 duplicate products or offers (AC02).
     * - Incompatible units never merge into the same master silently (AC02).
     * - Partial feeds or empty/failed batches never invent stock or mass-delete catalog (AC02).
     *
     * @param  array<int, array<string, mixed>>  $rawRows
     * @return array{created_masters: int, created_offers: int, updated_offers: int, unchanged: int, review_flagged: int, rejected: int}
     */
    public function importBatch(Supplier $supplier, array $rawRows, bool $isFullSnapshot = false): array
    {
        $stats = [
            'created_masters' => 0,
            'created_offers' => 0,
            'updated_offers' => 0,
            'unchanged' => 0,
            'review_flagged' => 0,
            'rejected' => 0,
        ];

        if ($rawRows === []) {
            return $stats;
        }

        $seenOfferIds = [];

        foreach ($rawRows as $raw) {
            $externalSku = trim((string) ($raw['external_sku'] ?? ''));
            $name = CatalogTextSanitizer::cleanName((string) ($raw['name'] ?? ''));
            $netCost = (int) ($raw['net_cost'] ?? 0);

            if ($externalSku === '' || $name === '' || $netCost <= 0) {
                $stats['rejected']++;

                continue;
            }

            $location = trim((string) ($raw['location'] ?? ($raw['origin_commune'] ?? 'RM')));
            $unit = mb_strtolower(trim((string) ($raw['unit'] ?? 'unidad')));
            $brandName = CatalogTextSanitizer::cleanName((string) ($raw['brand'] ?? ''));
            $categoryName = CatalogTextSanitizer::cleanName((string) ($raw['category'] ?? ''));
            $mpn = isset($raw['mpn']) && trim((string) $raw['mpn']) !== ''
                ? CatalogTextSanitizer::cleanName((string) $raw['mpn'])
                : null;
            $gtin = isset($raw['gtin']) && trim((string) $raw['gtin']) !== ''
                ? CatalogTextSanitizer::cleanName((string) $raw['gtin'])
                : null;
            $stockQty = array_key_exists('stock_qty', $raw) && $raw['stock_qty'] !== null
                ? (int) $raw['stock_qty']
                : null;

            $stockStatus = $raw['stock_status'] ?? ($stockQty !== null
                ? OfferStockStatus::DisponibleCotizar->value
                : OfferStockStatus::Desconocido->value);

            $leadTimeDays = isset($raw['lead_time_days']) && $raw['lead_time_days'] !== null
                ? (int) $raw['lead_time_days']
                : null;

            $weightKg = isset($raw['weight_kg']) && $raw['weight_kg'] !== null ? round((float) $raw['weight_kg'], 3) : null;
            $lengthCm = isset($raw['length_cm']) && $raw['length_cm'] !== null ? round((float) $raw['length_cm'], 2) : null;
            $widthCm = isset($raw['width_cm']) && $raw['width_cm'] !== null ? round((float) $raw['width_cm'], 2) : null;
            $heightCm = isset($raw['height_cm']) && $raw['height_cm'] !== null ? round((float) $raw['height_cm'], 2) : null;
            $volumetricKg = SupplierOffer::calculateVolumetricWeightKg($lengthCm, $widthCm, $heightCm);

            $logisticsPayload = [
                'pack_factor' => max(1, (int) ($raw['pack_factor'] ?? 1)),
                'norm_standard' => isset($raw['norm_standard']) && trim((string) $raw['norm_standard']) !== ''
                    ? CatalogTextSanitizer::cleanName((string) $raw['norm_standard'])
                    : null,
                'short_description' => CatalogTextSanitizer::short($raw['short_description'] ?? null, 500),
                'weight_kg' => $weightKg,
                'length_cm' => $lengthCm,
                'width_cm' => $widthCm,
                'height_cm' => $heightCm,
                'volumetric_weight_kg' => $volumetricKg,
                'is_fragile' => (bool) ($raw['is_fragile'] ?? false),
                'is_hazardous' => (bool) ($raw['is_hazardous'] ?? false),
                'is_stackable' => array_key_exists('is_stackable', $raw) ? (bool) $raw['is_stackable'] : true,
                'requires_pallet_or_crane' => (bool) ($raw['requires_pallet_or_crane'] ?? false),
                'origin_region' => $raw['origin_region'] ?? null,
                'origin_commune' => $raw['origin_commune'] ?? null,
                'origin_address' => $raw['origin_address'] ?? null,
            ];

            $hashPayload = [
                'name' => $name,
                'unit' => $unit,
                'brand' => $brandName,
                'category' => $categoryName,
                'mpn' => $mpn,
                'gtin' => $gtin,
                'net_cost' => $netCost,
                'list_cost' => isset($raw['list_cost']) ? (int) $raw['list_cost'] : null,
                'discount_percent' => (float) ($raw['discount_percent'] ?? 0),
                'discount_condition' => $raw['discount_condition'] ?? null,
                'stock_qty' => $stockQty,
                'stock_status' => $stockStatus,
                'moq' => (int) ($raw['moq'] ?? 1),
                'lead_time_days' => isset($raw['lead_time_days']) ? (int) $raw['lead_time_days'] : null,
                'logistics' => $logisticsPayload,
            ];
            $hash = hash('sha256', (string) json_encode($hashPayload));

            DB::transaction(function () use (
                $supplier,
                $raw,
                $externalSku,
                $location,
                $name,
                $unit,
                $brandName,
                $categoryName,
                $mpn,
                $gtin,
                $netCost,
                $stockQty,
                $stockStatus,
                $logisticsPayload,
                $hash,
                &$stats,
                &$seenOfferIds
            ): void {
                $existingOffer = SupplierOffer::query()
                    ->where('supplier_id', $supplier->id)
                    ->where('external_sku', $externalSku)
                    ->where('location', $location)
                    ->first();

                $expiresAt = now()->addMinutes(max(1, $supplier->ttl_minutes));

                if ($existingOffer && $existingOffer->import_hash === $hash) {
                    $existingOffer->update([
                        'fetched_at' => now(),
                        'expires_at' => $expiresAt,
                    ]);
                    $seenOfferIds[] = $existingOffer->id;
                    $stats['unchanged']++;

                    return;
                }

                $brand = $brandName !== '' ? Brand::firstOrCreate(['name' => $brandName]) : null;
                $category = $this->categories->resolve($categoryName, $name, $brandName);

                // Homologation strictly by GTIN or (Brand + MPN), or existing approved offer link (§12.6 / AC02).
                $candidateMaster = null;
                if ($gtin) {
                    $candidateMaster = Product::where('gtin', $gtin)->first();
                }
                if (! $candidateMaster && $brand && $mpn) {
                    $candidateMaster = Product::where('brand_id', $brand->id)->where('mpn', $mpn)->first();
                }
                if (! $candidateMaster && $existingOffer?->product) {
                    $candidateMaster = $existingOffer->product;
                }

                $needsReview = false;
                $reviewReason = null;
                $master = null;

                if ($candidateMaster) {
                    if (mb_strtolower(trim($candidateMaster->unit)) !== $unit) {
                        // Incompatible unit: never merge into master silently (AC02).
                        $needsReview = true;
                        $reviewReason = "Unidad incompatible con maestro {$candidateMaster->obrava_sku} ({$unit} vs {$candidateMaster->unit}).";
                        $stats['review_flagged']++;
                    } else {
                        $master = $candidateMaster;

                        // If this offer owns/updates a single-supplier master or master lacks logistics, enrich master logistics
                        if ($logisticsPayload['weight_kg'] !== null && (! $master->weight_kg || $existingOffer?->product_id === $master->id)) {
                            $master->update([
                                'category_id' => $category?->id ?? $master->category_id,
                                'brand_id' => $brand?->id ?? $master->brand_id,
                                'short_description' => $logisticsPayload['short_description'] ?? $master->short_description,
                                'pack_factor' => $logisticsPayload['pack_factor'],
                                'norm_standard' => $logisticsPayload['norm_standard'] ?? $master->norm_standard,
                                'weight_kg' => $logisticsPayload['weight_kg'],
                                'length_cm' => $logisticsPayload['length_cm'],
                                'width_cm' => $logisticsPayload['width_cm'],
                                'height_cm' => $logisticsPayload['height_cm'],
                                'volumetric_weight_kg' => $logisticsPayload['volumetric_weight_kg'],
                                'is_fragile' => $logisticsPayload['is_fragile'],
                                'is_hazardous' => $logisticsPayload['is_hazardous'],
                                'is_stackable' => $logisticsPayload['is_stackable'],
                                'requires_pallet_or_crane' => $logisticsPayload['requires_pallet_or_crane'],
                                'origin_region' => $logisticsPayload['origin_region'],
                                'origin_commune' => $logisticsPayload['origin_commune'],
                            ]);
                        }
                    }
                } elseif ($supplier->is_authorized_for_publication) {
                    $master = Product::create([
                        'category_id' => $category?->id,
                        'brand_id' => $brand?->id,
                        'sku' => $mpn ?: $externalSku,
                        'mpn' => $mpn,
                        'gtin' => $gtin,
                        'name' => $name,
                        'short_description' => $logisticsPayload['short_description'],
                        'description' => CatalogTextSanitizer::clean($raw['description'] ?? null),
                        'unit' => $unit,
                        'pack_factor' => $logisticsPayload['pack_factor'],
                        'norm_standard' => $logisticsPayload['norm_standard'],
                        'weight_kg' => $logisticsPayload['weight_kg'],
                        'length_cm' => $logisticsPayload['length_cm'],
                        'width_cm' => $logisticsPayload['width_cm'],
                        'height_cm' => $logisticsPayload['height_cm'],
                        'volumetric_weight_kg' => $logisticsPayload['volumetric_weight_kg'],
                        'is_fragile' => $logisticsPayload['is_fragile'],
                        'is_hazardous' => $logisticsPayload['is_hazardous'],
                        'is_stackable' => $logisticsPayload['is_stackable'],
                        'requires_pallet_or_crane' => $logisticsPayload['requires_pallet_or_crane'],
                        'origin_region' => $logisticsPayload['origin_region'],
                        'origin_commune' => $logisticsPayload['origin_commune'],
                        'price' => 0,
                        'stock' => $stockQty,
                        'availability' => ProductAvailability::fromStock($stockQty)->value,
                        'lead_time_days' => $leadTimeDays,
                        'is_active' => array_key_exists('is_active', $raw) ? (bool) $raw['is_active'] : true,
                        'is_featured' => (bool) ($raw['is_featured'] ?? false),
                        'synced_at' => now(),
                    ]);

                    if (isset($raw['attributes']) && is_array($raw['attributes'])) {
                        foreach ($raw['attributes'] as $idx => $attr) {
                            if (isset($attr['name'], $attr['value'])) {
                                $attributeName = mb_substr(CatalogTextSanitizer::cleanName((string) $attr['name']), 0, 255);
                                $attributeValue = mb_substr(CatalogTextSanitizer::cleanName((string) $attr['value']), 0, 255);

                                if ($attributeName === '' || $attributeValue === '') {
                                    continue;
                                }

                                $master->attributes()->create([
                                    'name' => $attributeName,
                                    'value' => $attributeValue,
                                    'is_public' => ProductAttributeVisibility::isPublic($attributeName, $attributeValue)
                                        && (bool) ($attr['is_public'] ?? true),
                                    'sort_order' => $idx + 1,
                                ]);
                            }
                        }
                    }

                    $stats['created_masters']++;
                } else {
                    $needsReview = true;
                    $reviewReason = 'Empresa en verificación comercial: se publicará automáticamente en cuanto OBRAVA active tu cuenta.';
                    $stats['review_flagged']++;
                }

                $offerPayload = array_merge($logisticsPayload, [
                    'product_id' => $master?->id,
                    'external_name' => $name,
                    'brand_name' => $brandName ?: null,
                    'category_name' => $categoryName ?: null,
                    'mpn' => $mpn,
                    'gtin' => $gtin,
                    'unit' => $unit,
                    'net_cost' => $netCost,
                    'list_cost' => isset($raw['list_cost']) ? (int) $raw['list_cost'] : null,
                    'discount_percent' => (float) ($raw['discount_percent'] ?? 0),
                    'discount_condition' => $raw['discount_condition'] ?? null,
                    'cost_source' => $raw['cost_source'] ?? null,
                    'cost_valid_from' => $raw['cost_valid_from'] ?? null,
                    'cost_valid_until' => $raw['cost_valid_until'] ?? null,
                    'cost_notes' => $raw['cost_notes'] ?? null,
                    'currency' => 'CLP',
                    'stock_qty' => $stockQty,
                    'stock_status' => $stockStatus,
                    'moq' => max(1, (int) ($raw['moq'] ?? 1)),
                    'lead_time_days' => isset($raw['lead_time_days']) ? (int) $raw['lead_time_days'] : null,
                    'pickup_cost_net' => isset($raw['pickup_cost_net']) ? (int) $raw['pickup_cost_net'] : null,
                    'fetched_at' => now(),
                    'expires_at' => $expiresAt,
                    'import_hash' => $hash,
                    'is_active' => array_key_exists('is_active', $raw) ? (bool) $raw['is_active'] : true,
                    'needs_review' => $needsReview,
                    'review_reason' => $reviewReason,
                ]);

                if ($existingOffer) {
                    $existingOffer->update($offerPayload);
                    $offer = $existingOffer;
                    $stats['updated_offers']++;
                } else {
                    $offer = SupplierOffer::create(array_merge($offerPayload, [
                        'supplier_id' => $supplier->id,
                        'external_sku' => $externalSku,
                        'location' => $location,
                    ]));
                    $stats['created_offers']++;
                }

                $seenOfferIds[] = $offer->id;

                if ($master && $offer->is_active) {
                    $this->refreshMasterPublishedSnapshot($master);
                }
            });
        }

        if ($isFullSnapshot && $seenOfferIds !== []) {
            SupplierOffer::query()
                ->where('supplier_id', $supplier->id)
                ->whereNotIn('id', $seenOfferIds)
                ->update(['is_active' => false]);
        }

        $supplier->update(['last_sync_at' => now()]);

        return $stats;
    }

    public function refreshMasterPublishedSnapshot(Product $master): void
    {
        $comparison = $this->comparator->compare($master, 1);
        $bestOffer = $comparison['best_offer'];

        if (! $bestOffer) {
            $master->update([
                'stock' => 0,
                'availability' => ProductAvailability::OnRequest->value,
                'lead_time_days' => null,
                'synced_at' => now(),
            ]);

            return;
        }

        $calc = $this->pricing->calculateLine(
            unitCostNet: $bestOffer->net_cost,
            quantity: 1,
            product: $master,
            offer: $bestOffer
        );

        $stock = $bestOffer->effectiveStock();

        $updates = [
            'price' => $calc['unit_net_price'],
            'stock' => $stock,
            'availability' => ProductAvailability::fromStock($stock)->value,
            'lead_time_days' => $bestOffer->lead_time_days,
            'synced_at' => now(),
        ];

        if ($bestOffer->weight_kg !== null) {
            $updates['weight_kg'] = $bestOffer->weight_kg;
            $updates['length_cm'] = $bestOffer->length_cm;
            $updates['width_cm'] = $bestOffer->width_cm;
            $updates['height_cm'] = $bestOffer->height_cm;
            $updates['volumetric_weight_kg'] = $bestOffer->volumetric_weight_kg;
            $updates['is_fragile'] = $bestOffer->is_fragile;
            $updates['is_hazardous'] = $bestOffer->is_hazardous;
            $updates['is_stackable'] = $bestOffer->is_stackable;
            $updates['requires_pallet_or_crane'] = $bestOffer->requires_pallet_or_crane;
            $updates['origin_region'] = $bestOffer->origin_region;
            $updates['origin_commune'] = $bestOffer->origin_commune;
        }

        $master->update($updates);
    }
}
