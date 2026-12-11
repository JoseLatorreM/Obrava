<?php

namespace App\Services\Taxonomy;

use App\Models\Category;
use App\Support\Taxonomy;
use RuntimeException;

/**
 * Resuelve la hoja pública de un producto que llega desde un proveedor o una
 * empresa, evitando que se creen categorías nuevas con nombres crudos.
 */
final class TaxonomyCategoryResolver
{
    public function __construct(
        private readonly TaxonomySynchronizer $synchronizer,
        private readonly TaxonomyClassifier $classifier,
    ) {}

    public function resolve(?string $categoryName, ?string $productName = null, ?string $brandName = null): Category
    {
        $slug = $this->classifier->classify($categoryName, $productName, $brandName);
        $category = $this->synchronizer->bySlug($slug);

        if ($category === null) {
            $this->synchronizer->ensureCategories();
            $category = $this->synchronizer->bySlug($slug);
        }

        if ($category === null) {
            $category = $this->synchronizer->bySlug(Taxonomy::fallbackLeaf());
        }

        if ($category === null) {
            throw new RuntimeException('No se pudo resolver la categoría pública del producto.');
        }

        return $category;
    }
}
