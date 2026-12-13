<?php

namespace App\Services\BravoQuote;

use App\Models\Product;
use App\Services\PublicQuote\Data\PublicQuoteDraft;
use App\Services\PublicQuote\Data\PublicQuoteLine;
use App\Services\PublicQuote\PublicCatalogResolver;
use App\Services\PublicQuote\PublicPrice;
use App\Settings\SiteSettings;
use Illuminate\Support\Str;

/**
 * Construye y revalida las líneas del cotizador BRAVO.
 * Toda la información comercial se recalcula en el servidor.
 */
final class BravoQuoteDraftFactory
{
    public function __construct(
        private readonly PublicCatalogResolver $catalog,
        private readonly PublicPrice $price,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function lineFromProduct(Product $product, int $quantity): array
    {
        return [
            'description' => $product->name,
            'quantity' => max(1, min(9999, $quantity)),
            'unit' => $product->unit ?: 'unidad',
            'sku' => $product->obrava_sku ?: $product->sku,
            'unit_price' => $this->price->net($product),
            'in_catalog' => true,
            'available' => $this->catalog->hasStock($product),
            'image_url' => $product->primaryImageUrl(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return list<PublicQuoteLine>
     */
    public function resolveLines(array $lines): array
    {
        $resolved = [];

        foreach ($lines as $line) {
            $description = trim((string) ($line['description'] ?? ''));
            $sku = isset($line['sku']) && $line['sku'] !== '' ? (string) $line['sku'] : null;
            $product = $this->catalog->match($description, $sku);

            $resolved[] = new PublicQuoteLine(
                description: $product?->name ?? $description,
                quantity: (int) $line['quantity'],
                unit: $product?->unit ?: (string) ($line['unit'] ?? 'unidad'),
                sku: $product?->obrava_sku ?? $sku,
                unitPrice: $product !== null ? $this->price->net($product) : null,
                inCatalog: $product !== null,
                available: $product !== null && $this->catalog->hasStock($product),
                imageUrl: $product?->primaryImageUrl(),
            );
        }

        return $resolved;
    }

    /**
     * @param  list<PublicQuoteLine>  $lines
     */
    public function draft(array $lines, string $sourceText): PublicQuoteDraft
    {
        $expiryDays = max(1, (int) config('obrava.bravo_quotes.expiry_days', 30));

        return new PublicQuoteDraft(
            token: Str::random(48),
            lines: $lines,
            sourceText: $sourceText !== '' ? $sourceText : 'Cotización preparada en el cotizador BRAVO.',
            createdAt: now()->toImmutable(),
            expiresAt: now()->addDays($expiryDays)->toImmutable(),
        );
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return array{netSubtotal: int, tax: int, total: int, taxRate: int, hasUnpriced: bool}
     */
    public function totals(array $lines): array
    {
        $netSubtotal = 0;
        $hasUnpriced = false;

        foreach ($lines as $line) {
            $quantity = (int) ($line['quantity'] ?? 0);
            $unitPrice = $line['unit_price'] ?? null;

            if ($quantity > 0 && is_numeric($unitPrice) && (int) $unitPrice >= 0) {
                $netSubtotal += $quantity * (int) $unitPrice;
            } else {
                $hasUnpriced = true;
            }
        }

        $taxRate = (int) app(SiteSettings::class)->tax_rate;
        $tax = (int) round($netSubtotal * ($taxRate / 100));

        return [
            'netSubtotal' => $netSubtotal,
            'tax' => $tax,
            'total' => $netSubtotal + $tax,
            'taxRate' => $taxRate,
            'hasUnpriced' => $hasUnpriced,
        ];
    }
}
