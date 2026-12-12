<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\Data\SearchOptions;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Motor único de búsqueda de catálogo.
 *
 * Estrategia:
 * 1. Intenta exigir todas las palabras significativas en nombre, SKU, MPN,
 *    marca o categoría (AND).
 * 2. Si no hay resultados, relaja a cualquiera de las palabras (OR).
 * 3. Solo si sigue vacío, busca en la descripción limpia como último recurso.
 * 4. Ordena por relevancia con CatalogRelevanceScorer.
 */
final class CatalogSearchService
{
    private const MAX_CANDIDATES = 400;

    private const DESCRIPTION_MIN_SCORE = 40;

    /** @var Collection<int, Brand>|null */
    private ?Collection $brands = null;

    /** @var Collection<int, Category>|null */
    private ?Collection $categories = null;

    public function __construct(
        private readonly CatalogRelevanceScorer $scorer,
    ) {}

    /**
     * @return Collection<int, Product>
     */
    public function search(string $query, ?SearchOptions $options = null): Collection
    {
        return collect($this->ranked($query, $options))
            ->pluck('product')
            ->values();
    }

    /**
     * @return list<array{product: Product, score: int}>
     */
    public function ranked(string $query, ?SearchOptions $options = null): array
    {
        $options ??= new SearchOptions();
        $query = trim($query);

        if ($query === '' && $options->extraKeywords === []) {
            return [];
        }

        $groups = SearchText::tokenGroups(
            trim($query.' '.implode(' ', $options->extraKeywords)),
            8,
        );

        if ($groups === []) {
            return [];
        }

        $groups = $this->withRelationIds($groups);

        $passes = [
            ['strict' => true, 'description' => false, 'min' => $options->minScore],
            ['strict' => false, 'description' => false, 'min' => $options->minScore],
        ];

        $results = [];

        if ($options->allowDescriptionFallback) {
            $passes[] = [
                'strict' => false,
                'description' => true,
                'min' => max($options->minScore, self::DESCRIPTION_MIN_SCORE),
            ];
        }

        foreach ($passes as $pass) {
            $candidates = $this->candidates($groups, $pass['strict'], $pass['description']);

            if ($candidates->isEmpty()) {
                continue;
            }

            $scored = [];

            foreach ($candidates as $product) {
                $score = $this->scorer->score($product, $query, $groups, $pass['description'], $options);

                if ($score >= $pass['min']) {
                    $scored[] = ['product' => $product, 'score' => $score];
                }
            }

            if ($scored === []) {
                continue;
            }

            $results = $this->merge($results, $scored);

            if ($pass['strict']) {
                $continue = ! $options->requireNameOrSku
                    && count($results) < min($options->limit, 10);
            } else {
                $continue = $options->allowDescriptionFallback
                    && count($groups) === 1
                    && count($results) < 10
                    && ! $pass['description'];
            }

            if (! $continue) {
                break;
            }
        }

        if ($results === []) {
            return [];
        }

        usort($results, [$this, 'compareResults']);

        return array_slice($results, 0, max(1, $options->limit));
    }

    /**
     * Ordena por relevancia y, en empates, primero lo que tiene stock y luego
     * por nombre para que el resultado sea estable y fácil de leer.
     *
     * @param  array{product: Product, score: int}  $left
     * @param  array{product: Product, score: int}  $right
     */
    private function compareResults(array $left, array $right): int
    {
        if ($left['score'] !== $right['score']) {
            return $right['score'] <=> $left['score'];
        }

        $leftStock = (int) ($left['product']->stock ?? 0) > 0 ? 1 : 0;
        $rightStock = (int) ($right['product']->stock ?? 0) > 0 ? 1 : 0;

        if ($leftStock !== $rightStock) {
            return $rightStock <=> $leftStock;
        }

        return strcasecmp((string) $left['product']->name, (string) $right['product']->name);
    }

    /**
     * Fusiona resultados de dos pasadas sin duplicar productos; conserva el
     * puntaje mayor.
     *
     * @param  list<array{product: Product, score: int}>  $current
     * @param  list<array{product: Product, score: int}>  $incoming
     * @return list<array{product: Product, score: int}>
     */
    private function merge(array $current, array $incoming): array
    {
        $byId = [];

        foreach (array_merge($current, $incoming) as $row) {
            $id = (int) $row['product']->id;

            if (! isset($byId[$id]) || $row['score'] > $byId[$id]['score']) {
                $byId[$id] = $row;
            }
        }

        return array_values($byId);
    }

    /**
     * Resuelve una sola vez los IDs de marca y categoría que coinciden con
     * cada grupo de palabras. Evita subconsultas correlacionadas por fila.
     *
     * @param  list<array{token: string, variants: list<string>, is_sku: bool}>  $groups
     * @return list<array{token: string, variants: list<string>, is_sku: bool, brand_ids: list<int>, category_ids: list<int>}>
     */
    private function withRelationIds(array $groups): array
    {
        $brands = $this->brands ??= Brand::query()->get(['id', 'name']);
        $categories = $this->categories ??= Category::query()->get(['id', 'name']);

        foreach ($groups as &$group) {
            $group['brand_ids'] = $this->matchingIds($brands, $group['variants']);
            $group['category_ids'] = $this->matchingIds($categories, $group['variants']);
        }

        unset($group);

        return $groups;
    }

    /**
     * @param  Collection<int, Brand|Category>  $models
     * @param  list<string>  $variants
     * @return list<int>
     */
    private function matchingIds(Collection $models, array $variants): array
    {
        $ids = [];

        foreach ($models as $model) {
            $name = SearchText::normalize((string) $model->name);

            foreach ($variants as $variant) {
                $needle = SearchText::normalize($variant);

                if ($needle !== '' && str_contains($name, $needle)) {
                    $ids[] = (int) $model->id;

                    break;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  list<array{token: string, variants: list<string>, is_sku: bool, brand_ids: list<int>, category_ids: list<int>}>  $groups
     * @return Collection<int, Product>
     */
    private function candidates(array $groups, bool $strict, bool $includeDescription): Collection
    {
        $query = Product::query()
            ->where('is_active', true)
            ->with(['brand', 'category', 'publicAttributes']);

        if ($strict) {
            foreach ($groups as $group) {
                $query->where(fn (Builder $sub) => $this->applyGroup($sub, $group, $includeDescription));
            }
        } else {
            $query->where(function (Builder $sub) use ($groups, $includeDescription): void {
                foreach ($groups as $group) {
                    $sub->orWhere(fn (Builder $inner) => $this->applyGroup($inner, $group, $includeDescription));
                }
            });
        }

        return $query
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit(self::MAX_CANDIDATES)
            ->get();
    }

    /**
     * @param  array{token: string, variants: list<string>, is_sku: bool, brand_ids: list<int>, category_ids: list<int>}  $group
     */
    private function applyGroup(Builder $query, array $group, bool $includeDescription): void
    {
        $variants = $group['variants'];
        $brandIds = $group['brand_ids'];
        $categoryIds = $group['category_ids'];

        $query->where(function (Builder $fields) use ($variants, $brandIds, $categoryIds, $includeDescription): void {
            foreach ($variants as $variant) {
                $like = '%'.$variant.'%';

                $fields->orWhere('name', 'like', $like)
                    ->orWhere('obrava_sku', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('mpn', 'like', $like)
                    ->orWhere('gtin', 'like', $like)
                    ->orWhere('short_description', 'like', $like);

                if ($includeDescription) {
                    // Solo se recorre el longtext legado cuando el producto aún
                    // no tiene short_description; el backfill elimina ese costo.
                    $fields->orWhere(function (Builder $legacy) use ($like): void {
                        $legacy->where(function (Builder $empty): void {
                            $empty->whereNull('short_description')
                                ->orWhere('short_description', '');
                        })->where('description', 'like', $like);
                    });
                }
            }

            $fields->orWhereHas('publicAttributes', function (Builder $attribute) use ($variants): void {
                $attribute->where(function (Builder $values) use ($variants): void {
                    foreach ($variants as $variant) {
                        $values->orWhere('value', 'like', '%'.$variant.'%');
                    }
                });
            });

            if ($brandIds !== []) {
                $fields->orWhereIn('brand_id', $brandIds);
            }

            if ($categoryIds !== []) {
                $fields->orWhereIn('category_id', $categoryIds);
            }
        });
    }
}
