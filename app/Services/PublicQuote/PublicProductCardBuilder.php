<?php

namespace App\Services\PublicQuote;

use App\Enums\ProductAvailability;
use App\Models\Product;

/**
 * Arma los datos públicos de una tarjeta de producto para el chat de BRAVO.
 * Nunca expone costos, márgenes ni atributos internos.
 */
final class PublicProductCardBuilder
{
    public function __construct(
        private readonly PublicPrice $publicPrice,
    ) {}

    /**
     * @return array{
     *   id: int, name: string, url: string, sku: string, image: ?string,
     *   brand: ?string, category: ?string, root_slug: string, mpn: ?string, unit: string,
     *   availability: string, badge: string, price: ?int, description: ?string,
     *   specs: list<array{name: string, value: string}>
     * }
     */
    public function build(Product $product): array
    {
        $availability = $product->availability ?? ProductAvailability::OnRequest;
        $attributes = $product->relationLoaded('publicAttributes')
            ? $product->publicAttributes
            : $product->publicAttributes()->get();

        return [
            'id' => (int) $product->id,
            'name' => (string) $product->name,
            'url' => route('producto.show', $product->slug),
            'sku' => (string) ($product->obrava_sku ?: $product->sku),
            'image' => $product->primaryImageUrl(),
            'brand' => $product->brand?->name,
            'category' => $product->category?->name,
            'root_slug' => (string) ($product->category?->root()?->slug ?? ''),
            'mpn' => $product->mpn,
            'unit' => (string) ($product->unit ?: 'unidad'),
            'availability' => $availability->label(),
            'badge' => $availability->badgeVariant(),
            'price' => $this->publicPrice->gross($product),
            'description' => $product->short_description ?: null,
            'specs' => $attributes
                ->take(4)
                ->map(fn ($attribute): array => [
                    'name' => (string) $attribute->name,
                    'value' => (string) $attribute->value,
                ])
                ->values()
                ->all(),
        ];
    }
}
