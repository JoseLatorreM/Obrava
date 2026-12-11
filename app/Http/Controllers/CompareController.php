<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Catalog\ProductComparator;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CompareController extends Controller
{
    public function index(ProductComparator $comparator): View
    {
        ['products' => $products, 'rows' => $rows] = $comparator->comparison();

        return view('comparador.index', [
            'products' => $products,
            'rows' => $rows,
            'quoteText' => $comparator->quoteText(),
            'seo' => [
                'title' => 'Comparar productos industriales',
                'description' => 'Compara hasta 4 productos por marca, norma, unidad de venta, empaque, disponibilidad y especificaciones técnicas antes de cotizar.',
                'canonical' => route('comparador.index'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Catálogo', 'url' => route('catalogo')],
                    ['name' => 'Comparador', 'url' => route('comparador.index')],
                ]),
            ],
        ]);
    }

    public function add(Request $request, ProductComparator $comparator): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
        ]);

        $product = Product::where('is_active', true)->find($validated['product_id']);

        if (! $product instanceof Product) {
            return back()->with('error', 'El producto ya no está disponible para comparar.');
        }

        return match ($comparator->add($product)) {
            'limit' => back()->with('error', 'Puedes comparar hasta '.ProductComparator::MAX_PRODUCTS.' productos. Quita uno para agregar otro.'),
            'exists' => back()->with('status', 'Ese producto ya está en el comparador.'),
            default => back()->with('status', "{$product->name} agregado al comparador."),
        };
    }

    public function remove(Request $request, ProductComparator $comparator): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
        ]);

        $comparator->remove((int) $validated['product_id']);

        return back()->with('status', 'Producto quitado del comparador.');
    }

    public function clear(ProductComparator $comparator): RedirectResponse
    {
        $comparator->clear();

        return back()->with('status', 'Comparador vaciado.');
    }
}
