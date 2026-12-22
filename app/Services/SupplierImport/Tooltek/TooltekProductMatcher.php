<?php

namespace App\Services\SupplierImport\Tooltek;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Cruza la clave Tooltek marca + SKU + presentación contra los maestros.
 *
 * No usa IA ni el resolvedor de taxonomía: si hay más de una coincidencia
 * deja la fila retenida para revisión humana.
 */
final class TooltekProductMatcher
{
    /**
     * @param  iterable<Product>  $products
     * @return array<string, list<Product>>
     */
    public function buildIndex(iterable $products): array
    {
        $index = [];

        foreach ($products as $product) {
            $codes = array_values(array_unique(array_filter([
                trim((string) $product->mpn),
                trim((string) $product->sku),
            ])));

            foreach ($codes as $code) {
                $index[$product->brand_id.'|'.$code][] = $product;
            }
        }

        return $index;
    }

    /**
     * @param  array<string, list<Product>>  $index
     * @return array{product: ?Product, multiple: bool}
     */
    public function match(
        array $index,
        Brand $brand,
        string $sku,
        string $presentation,
        string $unit,
        int $packFactor,
    ): array {
        $matches = [];
        $seen = [];

        foreach ($index[$brand->id.'|'.$sku] ?? [] as $product) {
            if (isset($seen[$product->id])) {
                continue;
            }

            if ($this->matches($product, $presentation, $unit, $packFactor)) {
                $seen[$product->id] = true;
                $matches[] = $product;
            }
        }

        if (count($matches) === 1) {
            return ['product' => $matches[0], 'multiple' => false];
        }

        return ['product' => null, 'multiple' => count($matches) > 1];
    }

    public function matches(Product $product, string $presentation, string $unit, int $packFactor): bool
    {
        $key = TooltekPresentation::key($presentation);

        foreach ($product->attributes as $attribute) {
            $name = Str::ascii(mb_strtolower(trim((string) $attribute->name)));

            if ($name === 'presentacion' && TooltekPresentation::key((string) $attribute->value) === $key) {
                return true;
            }
        }

        if (mb_strtolower(trim((string) $product->unit)) === $unit && (int) $product->pack_factor === $packFactor) {
            return true;
        }

        if ($key !== '' && $key !== 'unidad') {
            $nameKey = TooltekPresentation::key((string) $product->name);
            $pattern = '/\b'.preg_quote($key, '/').'\b/u';

            if (preg_match($pattern, $nameKey) === 1) {
                return true;
            }
        }

        return false;
    }
}
