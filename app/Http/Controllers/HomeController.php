<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\StructuredData;
use App\Support\TaxonomyV43;
use Illuminate\Contracts\View\View;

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
            ->with(['children' => fn ($q) => $q->where('is_active', true)])
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->limit(8)
            ->get();

        $products = Product::query()
            ->where('is_active', true)
            ->with(['category.parent.parent', 'images'])
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit(24)
            ->get();

        return view('inicio.inicio', [
            'categories' => $categories,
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
}
