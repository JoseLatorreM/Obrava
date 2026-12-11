<?php

namespace App\Services\Ai\Catalog;

use App\Models\Product;
use App\Services\Ai\Catalog\Contracts\CatalogIntentInterpreter;
use App\Services\Ai\Catalog\Data\CatalogIntent;
use App\Services\Catalog\CatalogSearchService;
use App\Services\Catalog\Data\SearchOptions;
use Illuminate\Support\Collection;

final class AiCatalogSearchService
{
    public function __construct(
        private readonly CatalogIntentInterpreter $interpreter,
        private readonly CatalogSearchService $catalogSearch,
    ) {}

    /**
     * @return array{intent: CatalogIntent, products: Collection<int, Product>}
     */
    public function search(string $query): array
    {
        $query = trim($query);
        $intent = $this->interpreter->interpret($query);

        if ($intent->keywords === [] && $intent->category === null) {
            return [
                'intent' => $intent,
                'products' => collect(),
            ];
        }

        $products = $this->catalogSearch->search($query, new SearchOptions(
            limit: 8,
            extraKeywords: $intent->keywords,
            minScore: 20,
            category: $intent->category,
            brand: $intent->brand,
            unit: $intent->unit,
        ));

        return [
            'intent' => $intent,
            'products' => $products,
        ];
    }
}
