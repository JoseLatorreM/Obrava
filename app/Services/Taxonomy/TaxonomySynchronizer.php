<?php

namespace App\Services\Taxonomy;

use App\Models\Category;
use App\Support\Taxonomy;

/**
 * Asegura que existan las raíces y hojas de `config/taxonomy.php`.
 * Es idempotente: se puede ejecutar en cada importación o despliegue.
 */
final class TaxonomySynchronizer
{
    /** @var array<string, Category>|null */
    private ?array $categories = null;

    public function ensureCategories(): void
    {
        foreach (Taxonomy::roots() as $rootIndex => $root) {
            $rootCategory = Category::updateOrCreate(
                ['slug' => $root['slug']],
                [
                    'name' => $root['name'],
                    'parent_id' => null,
                    'is_active' => true,
                    'sort_order' => $rootIndex + 1,
                ],
            );

            foreach ($root['children'] as $childIndex => $child) {
                Category::updateOrCreate(
                    ['slug' => $child['slug']],
                    [
                        'name' => $child['name'],
                        'parent_id' => $rootCategory->id,
                        'is_active' => true,
                        'sort_order' => $childIndex + 1,
                    ],
                );
            }
        }

        $this->categories = null;
    }

    public function bySlug(string $slug): ?Category
    {
        if ($this->categories === null) {
            $this->categories = Category::query()
                ->whereIn('slug', Taxonomy::targetSlugs())
                ->get()
                ->keyBy('slug')
                ->all();
        }

        return $this->categories[$slug] ?? null;
    }
}
