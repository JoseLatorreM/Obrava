<?php

namespace App\Services\Catalog;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Comparador público de productos.
 *
 * Guarda hasta 4 IDs en la sesión del visitante y arma la tabla de atributos
 * públicos reutilizando la ficha (`ProductSheetBuilder`). Nunca expone
 * precios, costos ni datos de abastecimiento.
 */
final class ProductComparator
{
    private const SESSION_KEY = 'obrava_compare_ids';

    public const MAX_PRODUCTS = 4;

    public function __construct(
        private readonly Session $session,
        private readonly ProductSheetBuilder $sheetBuilder,
    ) {}

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        $ids = $this->session->get(self::SESSION_KEY, []);

        if (! is_array($ids)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $ids), fn (int $id): bool => $id > 0));
    }

    public function contains(int $productId): bool
    {
        return in_array($productId, $this->ids(), true);
    }

    public function canAdd(): bool
    {
        return count($this->ids()) < self::MAX_PRODUCTS;
    }

    /**
     * @return 'added'|'exists'|'limit'
     */
    public function add(Product $product): string
    {
        $ids = $this->ids();

        if (in_array($product->id, $ids, true)) {
            return 'exists';
        }

        if (count($ids) >= self::MAX_PRODUCTS) {
            return 'limit';
        }

        $ids[] = $product->id;
        $this->session->put(self::SESSION_KEY, $ids);

        return 'added';
    }

    public function remove(int $productId): void
    {
        $this->session->put(
            self::SESSION_KEY,
            array_values(array_filter($this->ids(), fn (int $id): bool => $id !== $productId)),
        );
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    /**
     * Productos vigentes en el orden en que se agregaron.
     *
     * @return Collection<int, Product>
     */
    public function products(): Collection
    {
        $ids = $this->ids();

        if ($ids === []) {
            return collect();
        }

        $products = Product::query()
            ->with(['category', 'brand', 'images', 'publicAttributes'])
            ->where('is_active', true)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int $id): ?Product => $products->get($id))
            ->filter()
            ->values();
    }

    /**
     * Filas comparables: etiqueta + un valor por producto en el mismo orden.
     *
     * @return array{
     *   products: Collection<int, Product>,
     *   rows: list<array{label: string, values: array<int, string>}>
     * }
     */
    public function comparison(): array
    {
        $products = $this->products();

        if ($products->count() < 2) {
            return ['products' => $products, 'rows' => []];
        }

        $specs = $products->mapWithKeys(function (Product $product): array {
            $rows = collect($this->sheetBuilder->build($product)['specifications'])
                ->mapWithKeys(fn (array $row): array => [mb_strtolower($row['name']) => $row]);

            return [$product->id => $rows];
        });

        $labels = [];

        foreach ($products as $product) {
            foreach ($specs[$product->id] as $key => $row) {
                $labels[$key] ??= $row['name'];
            }
        }

        $rows = [];

        foreach ($labels as $key => $label) {
            $values = [];

            foreach ($products as $product) {
                $values[$product->id] = (string) ($specs[$product->id][$key]['value'] ?? '—');
            }

            $rows[] = ['label' => $label, 'values' => $values];
        }

        return ['products' => $products, 'rows' => $rows];
    }

    /**
     * Consulta de requerimiento con todos los productos comparados.
     */
    public function quoteText(): string
    {
        return $this->products()
            ->map(fn (Product $product): string => trim(($product->obrava_sku ?: $product->sku).' - '.$product->name))
            ->implode("\n");
    }
}
