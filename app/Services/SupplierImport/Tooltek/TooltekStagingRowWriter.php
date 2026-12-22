<?php

namespace App\Services\SupplierImport\Tooltek;

use App\Enums\OfferStockStatus;
use App\Enums\ProductAvailability;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;

/**
 * Escribe una fila Tooltek en staging: producto borrador, oferta inactiva y
 * atributos privados. Nunca publica ni asigna stock positivo.
 */
final class TooltekStagingRowWriter
{
    private const LOCATION = 'RM';

    private const COST_SOURCE = 'tooltek_control_interno_2026_12_22';

    private const REVIEW_REASON = 'Carga staging Tooltek: no publicar; validar vigencia, stock, presentación, equivalencias y foto exacta.';

    public function __construct(private readonly TooltekStagingMetadata $metadata) {}

    /**
     * @param  array<string, mixed>  $row
     * @param  array{unit: string, pack_factor: int}  $presentation
     * @param  array{cost_net: float, public_price: float, discount_fraction: float}  $cost
     * @return array{result: string, product_id: int, offer_id: int, created_product: bool, updated_draft: bool, created_offer: bool, updated_offer: bool}
     */
    public function write(
        array $row,
        Supplier $supplier,
        Category $category,
        Brand $brand,
        array $presentation,
        array $cost,
        ?Product $matchedProduct,
        ?SupplierOffer $existingOffer,
    ): array {
        $created = false;
        $updatedDraft = false;

        if ($matchedProduct === null) {
            $product = $this->createDraftProduct($row, $category, $brand, $presentation);
            $created = true;
            $updatedDraft = true;
            $result = 'NUEVO';
        } else {
            $product = $matchedProduct;
            $result = 'EXISTENTE';
            $updatedDraft = $this->shouldUpdateDraft($product, $supplier);

            if ($updatedDraft) {
                $this->updateDraftProduct($product, $row, $category, $brand, $presentation);
            }
        }

        $offerOutcome = $this->upsertOffer($existingOffer, $product, $supplier, $row, $presentation, $cost);

        if ($updatedDraft) {
            $this->metadata->syncAttributes($product, $row);
        }

        return [
            'result' => $result,
            'product_id' => (int) $product->id,
            'offer_id' => (int) $offerOutcome['offer']->id,
            'created_product' => $created,
            'updated_draft' => $updatedDraft,
            'created_offer' => (bool) $offerOutcome['created'],
            'updated_offer' => ! $offerOutcome['created'],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array{unit: string, pack_factor: int}  $presentation
     */
    private function createDraftProduct(array $row, Category $category, Brand $brand, array $presentation): Product
    {
        return Product::create(array_merge($this->draftAttributes($row, $category, $brand, $presentation), [
            'is_active' => false,
            'is_featured' => false,
            'has_authorized_image' => false,
        ]));
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array{unit: string, pack_factor: int}  $presentation
     */
    private function updateDraftProduct(Product $product, array $row, Category $category, Brand $brand, array $presentation): void
    {
        $product->update($this->draftAttributes($row, $category, $brand, $presentation));
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array{unit: string, pack_factor: int}  $presentation
     * @return array<string, mixed>
     */
    private function draftAttributes(array $row, Category $category, Brand $brand, array $presentation): array
    {
        $specs = trim((string) $row['specs']);

        return [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sku' => (string) $row['sku'],
            'mpn' => (string) $row['sku'],
            'gtin' => null,
            'name' => (string) $row['name'],
            'short_description' => $specs !== '' ? mb_substr($specs, 0, 500) : null,
            'description' => null,
            'price' => (int) $row['net_price'],
            'stock' => null,
            'availability' => ProductAvailability::OnRequest->value,
            'lead_time_days' => null,
            'unit' => $presentation['unit'],
            'pack_factor' => $presentation['pack_factor'],
            'synced_at' => now(),
        ];
    }

    private function shouldUpdateDraft(Product $product, Supplier $supplier): bool
    {
        if ($product->is_active) {
            return false;
        }

        if ($product->relationLoaded('offers')) {
            return $product->offers->where('supplier_id', '!=', $supplier->id)->isEmpty();
        }

        return ! $product->offers()->where('supplier_id', '!=', $supplier->id)->exists();
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array{unit: string, pack_factor: int}  $presentation
     * @param  array{cost_net: float, public_price: float, discount_fraction: float}  $cost
     * @return array{offer: SupplierOffer, created: bool}
     */
    private function upsertOffer(
        ?SupplierOffer $existingOffer,
        Product $product,
        Supplier $supplier,
        array $row,
        array $presentation,
        array $cost,
    ): array {
        $payload = $this->offerPayload($existingOffer, $product, $supplier, $row, $presentation, $cost);

        if ($existingOffer !== null) {
            $existingOffer->update($payload);

            return ['offer' => $existingOffer, 'created' => false];
        }

        $offer = SupplierOffer::create(array_merge($payload, [
            'supplier_id' => $supplier->id,
            'external_sku' => (string) $row['sku'],
            'location' => self::LOCATION,
        ]));

        return ['offer' => $offer, 'created' => true];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array{unit: string, pack_factor: int}  $presentation
     * @param  array{cost_net: float, public_price: float, discount_fraction: float}  $cost
     * @return array<string, mixed>
     */
    private function offerPayload(
        ?SupplierOffer $existingOffer,
        Product $product,
        Supplier $supplier,
        array $row,
        array $presentation,
        array $cost,
    ): array {
        $payload = [
            'product_id' => $product->id,
            'external_name' => mb_substr((string) $row['name'], 0, 255),
            'brand_name' => mb_substr((string) $row['brand'], 0, 120),
            'category_name' => mb_substr((string) $row['category_path'], 0, 255),
            'mpn' => (string) $row['sku'],
            'unit' => $presentation['unit'],
            'pack_factor' => $presentation['pack_factor'],
            'net_cost' => (int) round($cost['cost_net']),
            'discount_percent' => round($cost['discount_fraction'] * 100, 2),
            'discount_condition' => 'descuento_compra_marca',
            'cost_source' => self::COST_SOURCE,
            'cost_notes' => mb_substr($this->metadata->costNotes($row), 0, 255),
            'currency' => 'CLP',
            'stock_qty' => null,
            'stock_status' => OfferStockStatus::Desconocido->value,
            'moq' => 1,
            'lead_time_days' => null,
            'fetched_at' => now(),
            'expires_at' => now()->addMinutes(max(1, (int) $supplier->ttl_minutes)),
            'import_hash' => $this->metadata->importHash($row, $presentation, $cost),
        ];

        if ($existingOffer !== null && $existingOffer->is_active) {
            return $payload;
        }

        return array_merge($payload, [
            'is_active' => false,
            'needs_review' => true,
            'review_reason' => self::REVIEW_REASON,
        ]);
    }
}
