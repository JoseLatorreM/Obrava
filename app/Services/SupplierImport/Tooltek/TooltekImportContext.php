<?php

namespace App\Services\SupplierImport\Tooltek;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;

/**
 * Precarga categorías, marcas, ofertas y productos candidatos para procesar
 * el lote sin consultas por fila durante la validación.
 */
final class TooltekImportContext
{
    private const LOCATION = 'RM';

    private const PRODUCT_CHUNK = 200;

    public function __construct(private readonly TooltekProductMatcher $matcher) {}

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    public function build(array $rows, Supplier $supplier): array
    {
        $skus = array_values(array_unique(array_filter(array_column($rows, 'sku'))));
        $families = array_values(array_unique(array_filter(array_column($rows, 'family_code'))));
        $brandNames = array_values(array_unique(array_filter(array_column($rows, 'brand'))));

        $categories = Category::query()
            ->whereIn('taxonomy_code', $families)
            ->get()
            ->keyBy('taxonomy_code')
            ->all();

        $offers = SupplierOffer::query()
            ->where('supplier_id', $supplier->id)
            ->where('location', self::LOCATION)
            ->with(['product.attributes', 'product.offers'])
            ->get()
            ->keyBy('external_sku')
            ->all();

        return [
            'categories' => $categories,
            'brands' => $this->brands($brandNames),
            'offers' => $offers,
            'product_index' => $this->matcher->buildIndex($this->candidateProducts($skus, $offers)),
        ];
    }

    /**
     * @param  list<string>  $names
     * @return array<string, Brand>
     */
    private function brands(array $names): array
    {
        $brands = [];

        foreach ($names as $name) {
            $brand = Brand::query()
                ->whereRaw('UPPER(name) = ?', [mb_strtoupper($name)])
                ->first();

            $brands[$name] = $brand ?? Brand::create(['name' => $name]);
        }

        return $brands;
    }

    /**
     * @param  list<string>  $skus
     * @param  array<string, SupplierOffer>  $offers
     * @return list<Product>
     */
    private function candidateProducts(array $skus, array $offers): array
    {
        $products = [];

        foreach (array_chunk($skus, self::PRODUCT_CHUNK) as $chunk) {
            $batch = Product::query()
                ->where(function ($query) use ($chunk): void {
                    $query->whereIn('mpn', $chunk)->orWhereIn('sku', $chunk);
                })
                ->with(['attributes', 'offers'])
                ->get();

            foreach ($batch as $product) {
                $products[(int) $product->id] = $product;
            }
        }

        foreach ($offers as $offer) {
            if ($offer->product !== null) {
                $products[(int) $offer->product->id] = $offer->product;
            }
        }

        return array_values($products);
    }
}
