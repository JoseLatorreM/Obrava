<?php

namespace App\Services\PublicQuote;

use App\Models\Product;
use App\Services\Catalog\CatalogSearchService;
use App\Services\Catalog\Data\SearchOptions;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Resuelve texto libre contra el catálogo público.
 *
 * Solo considera productos activos. El agente público puede mostrar el precio
 * neto de referencia; los descuentos y condiciones especiales requieren una
 * empresa registrada y verificada.
 */
final class PublicCatalogResolver
{
    public function __construct(
        private readonly CatalogSearchService $catalogSearch,
    ) {}

    /**
     * @return Collection<int, Product>
     */
    public function search(string $text, int $limit = 5, int $minScore = 20): Collection
    {
        return $this->catalogSearch->search($text, new SearchOptions(
            limit: $limit,
            minScore: $minScore,
        ));
    }

    public function match(string $description, ?string $sku = null): ?Product
    {
        $sku = trim((string) $sku);

        if ($sku !== '') {
            $product = Product::query()
                ->where('is_active', true)
                ->where(function (Builder $query) use ($sku): void {
                    $query->where('obrava_sku', $sku)
                        ->orWhere('sku', $sku)
                        ->orWhere('mpn', $sku);
                })
                ->first();

            if (! $product) {
                $like = '%'.$sku.'%';

                $product = Product::query()
                    ->where('is_active', true)
                    ->where(function (Builder $query) use ($like): void {
                        $query->where('obrava_sku', 'like', $like)
                            ->orWhere('sku', 'like', $like)
                            ->orWhere('mpn', 'like', $like);
                    })
                    ->first();
            }

            if ($product) {
                return $product;
            }
        }

        // Para una línea de cotización se exige una coincidencia en el nombre
        // o SKU; una descripción genérica no basta para asignar un producto.
        return $this->catalogSearch->search($description, new SearchOptions(
            limit: 1,
            allowDescriptionFallback: false,
            minScore: 60,
            requireNameOrSku: true,
        ))->first();
    }

    public function hasStock(Product $product): bool
    {
        return (int) ($product->stock ?? 0) > 0;
    }

    /**
     * @return list<string>
     */
    public function keywords(string $text, int $limit = 5): array
    {
        return array_map(
            static fn (array $group): string => $group['token'],
            SearchText::tokenGroups($text, $limit),
        );
    }
}
