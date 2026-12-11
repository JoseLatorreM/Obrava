<?php

namespace App\Services\Taxonomy;

use App\Models\Category;
use App\Support\SearchText;
use App\Support\TaxonomyV43;

/**
 * Resuelve la familia/subcategoría V4.3 para un producto importado usando la
 * Guía IA del maestro. Si no hay coincidencia suficiente, deja la categoría
 * nula en vez de inventar una.
 */
final class TaxonomyV43Resolver
{
    public function __construct(private readonly TaxonomyV43Matcher $matcher) {}

    public function resolve(?string $categoryName, ?string $productName = null, ?string $brandName = null): ?Category
    {
        $text = trim(implode(' ', array_filter([
            (string) $productName,
            (string) $brandName,
            (string) $categoryName,
        ])));

        $match = $this->matcher->match($text);

        if ($match !== null) {
            return Category::query()
                ->where('taxonomy_code', $match['code'])
                ->first();
        }

        $category = SearchText::normalize((string) $categoryName);

        if ($category === '') {
            return null;
        }

        foreach (TaxonomyV43::subcategories() as $node) {
            $name = SearchText::normalize((string) $node['name']);

            if ($name !== '' && str_contains($category, $name)) {
                return Category::query()
                    ->where('taxonomy_code', $node['code'])
                    ->first();
            }
        }

        return null;
    }
}
