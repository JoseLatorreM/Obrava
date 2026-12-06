<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;

class BrandController extends Controller
{
    public function show(string $slug): View
    {
        $brand = Brand::query()
            ->where('slug', $slug)
            ->firstOrFail();

        $products = Product::query()
            ->where('brand_id', $brand->id)
            ->where('is_active', true)
            ->with(['category', 'brand', 'images'])
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->paginate(24);

        abort_if($products->total() === 0, 404);

        return view('marca.marca', [
            'brand' => $brand,
            'products' => $products,
            'seo' => [
                'title' => 'Productos '.$brand->name,
                'description' => 'Catálogo '.$brand->name.' disponible en OBRAVA.CL. Cotiza productos de la marca para tu empresa con facturación y despacho.',
                'canonical' => route('marca.show', $brand->slug),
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
