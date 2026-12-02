<?php

namespace App\Services\Ai\Catalog;

use App\Models\Product;
use App\Services\Ai\Catalog\Contracts\CatalogIntentInterpreter;
use App\Services\Ai\Catalog\Data\CatalogIntent;
use App\Support\SearchTerms;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class AiCatalogSearchService
{
    public function __construct(
        private readonly CatalogIntentInterpreter $interpreter,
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

        $products = $this->query($intent)->limit(8)->get();

        // Si la consulta completa no devuelve nada, se relajan categoría y filtros
        // manteniendo las palabras clave más relevantes.
        if ($products->isEmpty() && $intent->keywords !== []) {
            $relaxed = new CatalogIntent(
                keywords: array_slice($intent->keywords, 0, 2),
                category: null,
                unit: null,
                brand: null,
                summary: $intent->summary,
            );

            $products = $this->query($relaxed)->limit(8)->get();
            $intent = $relaxed;
        }

        return [
            'intent' => $intent,
            'products' => $products,
        ];
    }

    /**
     * @return Builder<Product>
     */
    private function query(CatalogIntent $intent): Builder
    {
        $query = Product::query()
            ->where('is_active', true)
            ->with(['category', 'brand', 'images']);

        if ($intent->keywords !== []) {
            $query->where(function (Builder $sub) use ($intent): void {
                foreach ($intent->keywords as $keyword) {
                    foreach (SearchTerms::variants($keyword) as $variant) {
                        $like = '%'.$variant.'%';

                        $sub->orWhere('name', 'like', $like)
                            ->orWhere('sku', 'like', $like)
                            ->orWhere('obrava_sku', 'like', $like)
                            ->orWhere('mpn', 'like', $like)
                            ->orWhere('gtin', 'like', $like)
                            ->orWhere('short_description', 'like', $like);
                    }
                }
            });
        }

        if ($intent->category !== null) {
            $query->whereHas('category', fn (Builder $category) => $category->where('name', 'like', '%'.$intent->category.'%'));
        }

        if ($intent->brand !== null) {
            $query->whereHas('brand', fn (Builder $brand) => $brand->where('name', 'like', '%'.$intent->brand.'%'));
        }

        if ($intent->unit !== null) {
            $query->where('unit', $intent->unit);
        }

        return $query->orderByDesc('is_featured')->orderBy('name');
    }
}
