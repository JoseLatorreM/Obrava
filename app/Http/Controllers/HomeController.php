<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\RootCategoryVisibility;
use App\Support\BrandCopy;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    public function __construct(private readonly RootCategoryVisibility $rootVisibility) {}

    /**
     * Home pública: selección de catálogo + categorías activas.
     * El catálogo completo sigue viviendo en /productos con Livewire.
     */
    public function index(): View
    {
        $countsByRoot = $this->rootVisibility->countsByRoot();
        $visibleRootSlugs = $this->rootVisibility->visibleRootSlugs($countsByRoot);

        $categories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->whereIn('slug', $visibleRootSlugs)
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
            'categoryProductCounts' => $countsByRoot,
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

}
