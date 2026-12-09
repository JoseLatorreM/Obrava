<?php

namespace App\Services\PublicQuote;

use App\Models\Product;
use App\Models\SupplierOffer;

/**
 * Precio público general: costo de la mejor oferta por el factor 1,5 del
 * documento de márgenes, más IVA. No aplica descuentos de empresa; esos se
 * habilitan al registrar y verificar la cuenta.
 */
final class PublicPrice
{
    public const FACTOR = 1.5;

    public const VAT_RATE = 1.19;

    public function net(Product $product): ?int
    {
        $offer = $this->bestOffer($product);

        if ($offer !== null && (int) $offer->net_cost > 0) {
            return (int) round((int) $offer->net_cost * self::FACTOR);
        }

        // Fallback: el precio del motor usa margen 30% (factor 1,4286).
        return (int) $product->price > 0
            ? (int) round((int) $product->price * 1.05)
            : null;
    }

    public function gross(Product $product): ?int
    {
        $net = $this->net($product);

        return $net === null ? null : (int) round($net * self::VAT_RATE);
    }

    private function bestOffer(Product $product): ?SupplierOffer
    {
        if ($product->relationLoaded('offers')) {
            return $product->offers->first();
        }

        return $product->offers()
            ->where('is_active', true)
            ->where('net_cost', '>', 0)
            ->orderBy('moq')
            ->orderBy('net_cost')
            ->first();
    }
}
