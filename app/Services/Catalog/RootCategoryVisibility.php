<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Support\TaxonomyV43;

/**
 * Decide qué áreas raíz V4.3 se muestran en menú, home y catálogo.
 *
 * Una raíz con poca masa crítica queda oculta hasta superar el mínimo de
 * productos activos configurado (`obrava.taxonomy.min_active_products_for_root`).
 */
final class RootCategoryVisibility
{
    /**
     * @return array<int, int> productos activos por id de categoría raíz
     */
    public function countsByRoot(): array
    {
        $parents = Category::query()->pluck('parent_id', 'id');

        $rootFor = static function (int $id) use ($parents): int {
            while (($parent = $parents[$id] ?? null) !== null) {
                $id = (int) $parent;
            }

            return $id;
        };

        $counts = [];

        $rows = Product::query()
            ->where('is_active', true)
            ->whereNotNull('category_id')
            ->selectRaw('category_id, COUNT(*) as total')
            ->groupBy('category_id')
            ->get();

        foreach ($rows as $row) {
            $rootId = $rootFor((int) $row->category_id);
            $counts[$rootId] = ($counts[$rootId] ?? 0) + (int) $row->total;
        }

        return $counts;
    }

    /**
     * @param  array<int, int>|null  $countsByRoot
     * @return list<string>
     */
    public function visibleRootSlugs(?array $countsByRoot = null): array
    {
        $countsByRoot ??= $this->countsByRoot();
        $minimum = max(1, (int) config('obrava.taxonomy.min_active_products_for_root', 50));

        $rootIds = Category::query()
            ->whereNull('parent_id')
            ->whereIn('slug', TaxonomyV43::rootSlugs())
            ->pluck('id', 'slug');

        $visible = [];

        foreach (TaxonomyV43::rootSlugs() as $slug) {
            $rootId = (int) ($rootIds[$slug] ?? 0);

            if ($rootId > 0 && ($countsByRoot[$rootId] ?? 0) >= $minimum) {
                $visible[] = $slug;
            }
        }

        return $visible;
    }
}
