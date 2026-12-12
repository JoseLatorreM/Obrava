<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\BrandCopy;
use App\Support\StructuredData;
use App\Support\TaxonomyV43;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    /**
     * Home pública: selección de catálogo + categorías activas.
     * El catálogo completo sigue viviendo en /productos con Livewire.
     */
    public function index(): View
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->whereIn('slug', TaxonomyV43::rootSlugs())
            ->orderBy('sort_order')
            ->get();

        $products = Product::query()
            ->where('is_active', true)
            ->with(['category.parent.parent', 'images'])
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit(12)
            ->get();

        return view('inicio.inicio', [
            'categories' => $categories,
            'categoryProductCounts' => $this->productCountsByRoot(),
            'brands' => $this->featuredBrands(),
            'products' => $products,
            'catalogTotal' => Product::query()->where('is_active', true)->count(),
            'seo' => [
                'full_title' => (string) config('seo.home_title'),
                'description' => (string) config('seo.default_description'),
                'canonical' => route('inicio'),
                'json_ld' => [
                    StructuredData::organization(),
                    StructuredData::website(),
                ],
            ],
        ]);
    }

    /**
     * Marcas con copy propio y productos activos. El contenido editorial ya
     * existe en `resources/data/marcas.php`; solo se listan marcas reales.
     *
     * @return Collection<int, Brand>
     */
    private function featuredBrands(): Collection
    {
        return Brand::query()
            ->withCount(['products' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get()
            ->filter(fn (Brand $brand): bool => $brand->products_count > 0 && BrandCopy::for($brand->slug) !== null)
            ->take(15)
            ->values();
    }

    /**
     * Productos activos por área raíz. Una sola lectura de categorías y otra
     * de productos, para no consultar por cada una de las 15 áreas V4.3.
     *
     * @return array<int, int>
     */
    private function productCountsByRoot(): array
    {
        $parents = Category::query()->pluck('parent_id', 'id');

        $rootFor = static function (int $id) use ($parents): int {
            while (($parent = $parents[$id] ?? null) !== null) {
                $id = (int) $parent;
            }

            return $id;
        };

        return Product::query()
            ->where('is_active', true)
            ->whereNotNull('category_id')
            ->pluck('category_id')
            ->countBy(static fn ($id): int => $rootFor((int) $id))
            ->all();
    }
}
