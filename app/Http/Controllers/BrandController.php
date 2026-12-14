<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\BrandCopy;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function show(Request $request, string $slug): View
    {
        $brand = Brand::query()
            ->where('slug', $slug)
            ->firstOrFail();

        $categorySlug = $request->query('categoria');
        $categorySlug = is_string($categorySlug) ? trim($categorySlug) : null;

        $categoryIds = Product::query()
            ->where('brand_id', $brand->id)
            ->where('is_active', true)
            ->whereNotNull('category_id')
            ->distinct()
            ->pluck('category_id');

        $categories = Category::query()
            ->whereIn('id', $categoryIds)
            ->orderBy('name')
            ->get();

        $selectedCategory = $categorySlug !== null && $categorySlug !== ''
            ? $categories->firstWhere('slug', $categorySlug)
            : null;

        $products = Product::query()
            ->where('brand_id', $brand->id)
            ->where('is_active', true)
            ->when($selectedCategory, fn ($query) => $query->where('category_id', $selectedCategory->id))
            ->with(['category', 'brand', 'images'])
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        abort_if($products->total() === 0, 404);

        $indexable = BrandCopy::for($brand->slug) !== null;
        $copy = BrandCopy::for($brand->slug) ?? BrandCopy::fallback($brand->name);

        return view('marca.marca', [
            'brand' => $brand,
            'products' => $products,
            'copy' => $copy,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'seo' => [
                'title' => $brand->name.': productos y cotización B2B',
                'description' => $copy['seo_description'],
                'canonical' => route('marca.show', $brand->slug),
                'robots' => $indexable ? null : 'noindex, follow',
                'json_ld' => [
                    StructuredData::itemList($products->getCollection()),
                    StructuredData::breadcrumbs([
                        ['name' => 'Inicio', 'url' => route('inicio')],
                        ['name' => 'Catálogo', 'url' => route('catalogo')],
                        ['name' => $brand->name, 'url' => route('marca.show', $brand->slug)],
                    ]),
                ],
            ],
        ]);
    }
}
