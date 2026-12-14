<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\CategoryRedirect;
use App\Models\Product;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Catalog\ProductSheetBuilder;
use App\Settings\SiteSettings;
use App\Support\PublicGuides;
use App\Support\StructuredData;
use App\Support\TaxonomyV43;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(): View
    {
        return view('catalogo.catalogo', [
            'catalogTotal' => Product::query()->where('is_active', true)->count(),
            'categoryTotal' => Category::query()
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->whereIn('slug', TaxonomyV43::rootSlugs())
                ->count(),
            'brandTotal' => Brand::query()
                ->whereHas('products', fn ($query) => $query->where('is_active', true))
                ->count(),
            'seo' => [
                'title' => 'Catálogo de productos industriales',
                'description' => 'Explora herramientas, EPP, pernos, consumibles, materiales y maquinaria para empresas. Revisa disponibilidad y cotiza con tu ejecutivo.',
                'canonical' => route('catalogo'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Catálogo', 'url' => route('catalogo')],
                ]),
            ],
        ]);
    }

    public function category(string $slug): View|RedirectResponse
    {
        $category = Category::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with(['children' => fn ($q) => $q->where('is_active', true)])
            ->first();

        if (! $category) {
            $redirect = CategoryRedirect::query()->where('from_slug', $slug)->first();

            if ($redirect) {
                return redirect()->route('categoria.show', $redirect->to_slug, 301);
            }

            abort(Category::query()->where('slug', $slug)->exists() ? 410 : 404);
        }

        return view('categoria.categoria', [
            'category' => $category,
            'seo' => [
                'title' => $category->name,
                'description' => $category->description
                    ?: 'Productos de '.$category->name.' para empresas en Chile. Revisa disponibilidad y solicita cotización formal con facturación y despacho.',
                'canonical' => route('categoria.show', $category->slug),
                'robots' => $category->isIndexable() ? null : 'noindex, follow',
                'json_ld' => [
                    StructuredData::itemList($this->categoryProducts($category)),
                    StructuredData::breadcrumbs([
                        ['name' => 'Inicio', 'url' => route('inicio')],
                        ['name' => 'Catálogo', 'url' => route('catalogo')],
                        ['name' => $category->name, 'url' => route('categoria.show', $category->slug)],
                    ]),
                ],
            ],
        ]);
    }

    /**
     * Muestra acotada para datos estructurados; el listado real lo carga Livewire.
     *
     * @return \Illuminate\Support\Collection<int, Product>
     */
    private function categoryProducts(Category $category): \Illuminate\Support\Collection
    {
        return Product::query()
            ->whereIn('category_id', $category->descendantIds())
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit(20)
            ->get();
    }

    public function product(string $slug, Request $request): View
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with(['category.parent', 'brand', 'images', 'publicAttributes'])
            ->first();

        // Un producto retirado conserva su URL: 410 avisa a los buscadores que
        // la página existió y no volverá, sin recurrir a un borrado duro.
        if (! $product) {
            abort(Product::query()->where('slug', $slug)->exists() ? 410 : 404);
        }

        $related = Product::query()
            ->where('is_active', true)
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->with(['category', 'images'])
            ->limit(4)
            ->get();

        $settings = app(SiteSettings::class);
        $showPrice = $settings->public_prices_enabled
            || (auth()->user()?->canViewPrivatePrices() ?? false);

        app(AnalyticsRecorder::class)->record('view_item', [
            'item_id' => $product->obrava_sku ?: $product->sku,
            'item_name' => $product->name,
            'item_brand' => $product->brand?->name,
            'item_category' => $product->category?->name,
            'price' => $showPrice ? (int) $product->price : null,
            'currency' => 'CLP',
        ], $request);

        $breadcrumbs = [
            ['name' => 'Inicio', 'url' => route('inicio')],
            ['name' => 'Catálogo', 'url' => route('catalogo')],
        ];

        if ($product->category) {
            $breadcrumbs[] = [
                'name' => $product->category->name,
                'url' => route('categoria.show', $product->category->slug),
            ];
        }

        $breadcrumbs[] = [
            'name' => $product->name,
            'url' => route('producto.show', $product->slug),
        ];

        return view('producto.producto', [
            'product' => $product,
            'related' => $related,
            'sheet' => app(ProductSheetBuilder::class)->build($product),
            'guides' => PublicGuides::forCategories([
                $product->category?->slug,
                $product->category?->parent?->slug,
            ]),
            'seo' => [
                'title' => $product->name,
                'description' => $product->short_description ?: null,
                'canonical' => route('producto.show', $product->slug),
                'robots' => $product->isIndexable() ? null : 'noindex, follow',
                'image' => $product->primaryImageUrl(),
                'type' => 'product',
                'json_ld' => [
                    StructuredData::product($product, $showPrice),
                    StructuredData::breadcrumbs($breadcrumbs),
                ],
            ],
        ]);
    }
}
