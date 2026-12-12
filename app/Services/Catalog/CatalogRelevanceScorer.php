<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Services\Catalog\Data\SearchOptions;
use App\Support\SearchText;

/**
 * Puntúa la relevancia de un producto frente a una consulta.
 *
 * Prioridad: SKU exacto > nombre > marca/categoría > descripción limpia.
 * Las coincidencias de HTML/CSS se descartan porque la descripción se limpia
 * antes de puntuar.
 */
final class CatalogRelevanceScorer
{
    /**
     * @param  list<array{token: string, variants: list<string>, is_sku: bool, brand_ids: list<int>, category_ids: list<int>}>  $groups
     */
    public function score(
        Product $product,
        string $query,
        array $groups,
        bool $includeDescription,
        SearchOptions $options,
    ): int {
        $name = SearchText::normalize((string) $product->name);
        $sku = SearchText::normalize(implode(' ', array_filter([
            $product->obrava_sku,
            $product->sku,
            $product->mpn,
            $product->gtin,
        ])));
        $brand = SearchText::normalize((string) ($product->brand?->name ?? ''));
        $category = SearchText::normalize((string) ($product->category?->name ?? ''));
        $short = SearchText::normalize((string) ($product->short_description ?? ''));
        $attributes = $product->relationLoaded('publicAttributes')
            ? SearchText::normalize($product->publicAttributes->pluck('value')->implode(' '))
            : '';
        $description = $includeDescription
            ? SearchText::normalize(SearchText::cleanDescription($product->description))
            : '';

        $score = 0;
        $matchedGroups = 0;
        $nameOrSkuHit = false;

        foreach ($groups as $group) {
            $hit = false;
            $skuHit = false;
            $nameHit = false;
            $nameStartHit = false;
            $nameInnerHit = false;
            $brandHit = false;
            $categoryHit = false;
            $shortHit = false;
            $attributesHit = false;
            $descriptionHit = false;

            foreach ($group['variants'] as $variant) {
                $needle = SearchText::normalize($variant);

                if ($needle === '') {
                    continue;
                }

                if ($sku !== '' && str_contains($sku, $needle)) {
                    $skuHit = true;
                    $hit = true;
                }

                if ($name !== '' && str_contains($name, $needle)) {
                    $nameHit = true;

                    if (str_starts_with($name, $needle)) {
                        $nameStartHit = true;
                    } elseif (str_contains($name, ' '.$needle)) {
                        $nameInnerHit = true;
                    }

                    $hit = true;
                }

                if ($brand !== '' && str_contains($brand, $needle)) {
                    $brandHit = true;
                    $hit = true;
                }

                if ($category !== '' && str_contains($category, $needle)) {
                    $categoryHit = true;
                    $hit = true;
                }

                if ($short !== '' && str_contains($short, $needle)) {
                    $shortHit = true;
                    $hit = true;
                }

                if ($attributes !== '' && str_contains($attributes, $needle)) {
                    $attributesHit = true;
                    $hit = true;
                }

                if ($description !== '' && str_contains($description, $needle)) {
                    $descriptionHit = true;
                    $hit = true;
                }
            }

            $hits = [
                'sku' => $skuHit,
                'name' => $nameHit,
                'name_start' => $nameStartHit,
                'name_inner' => $nameInnerHit,
                'brand' => $brandHit,
                'category' => $categoryHit,
                'short' => $shortHit,
                'attributes' => $attributesHit,
                'description' => $descriptionHit,
            ];

            $score += $this->groupScore($group, $hits);

            if ($hit) {
                $matchedGroups++;
            }

            if (($skuHit && ($group['is_sku'] ?? false)) || $nameHit) {
                $nameOrSkuHit = true;
            }
        }

        if ($options->requireNameOrSku && ! $nameOrSkuHit) {
            return 0;
        }

        $score += $this->phraseBonus($query, $name);
        $score += $this->softFilterBonus($product, $category, $brand, $options);
        $score += $matchedGroups * 15;

        // La disponibilidad desempata y ayuda a que el visitante vea primero
        // lo que se puede despachar; no supera una coincidencia de nombre.
        if ((int) ($product->stock ?? 0) > 0) {
            $score += 6;
        }

        if ($product->is_featured) {
            $score += 5;
        }

        return $score;
    }

    /**
     * @param  array{sku: bool, name: bool, name_start: bool, name_inner: bool, brand: bool, category: bool, short: bool, attributes: bool, description: bool}  $hits
     */
    private function groupScore(array $group, array $hits): int
    {
        $score = 0;

        if ($hits['sku']) {
            $score += ($group['is_sku'] ?? false) ? 1000 : 120;
        }

        if ($hits['name']) {
            $score += 80;
        }

        if ($hits['name_start']) {
            $score += 20;
        } elseif ($hits['name_inner']) {
            $score += 5;
        }

        if ($hits['brand']) {
            $score += 35;
        }

        if ($hits['category']) {
            $score += 30;
        }

        if ($hits['short']) {
            $score += 20;
        }

        if ($hits['attributes']) {
            $score += 12;
        }

        if ($hits['description']) {
            $score += 8;
        }

        if (in_array(true, $hits, true)) {
            $score += min(30, mb_strlen((string) $group['token']) * 2);
        }

        return $score;
    }

    private function phraseBonus(string $query, string $name): int
    {
        $normalizedQuery = SearchText::normalize($query);

        if ($normalizedQuery === '' || ! str_contains($normalizedQuery, ' ') || $name === '') {
            return 0;
        }

        return str_contains($name, $normalizedQuery) ? 120 : 0;
    }

    private function softFilterBonus(Product $product, string $category, string $brand, SearchOptions $options): int
    {
        $score = 0;

        if ($options->category !== null && $category !== '') {
            $needle = SearchText::normalize($options->category);

            if ($needle !== '' && str_contains($category, $needle)) {
                $score += 40;
            }
        }

        if ($options->brand !== null && $brand !== '') {
            $needle = SearchText::normalize($options->brand);

            if ($needle !== '' && str_contains($brand, $needle)) {
                $score += 35;
            }
        }

        if ($options->unit !== null && $product->unit !== null
            && SearchText::normalize((string) $product->unit) === SearchText::normalize($options->unit)) {
            $score += 10;
        }

        return $score;
    }
}
