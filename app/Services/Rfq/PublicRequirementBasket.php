<?php

namespace App\Services\Rfq;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Lista pública de requerimiento (sin precios) para la web.
 * Vive en sesión y solo guarda producto + cantidad; nunca costos ni precios.
 */
final class PublicRequirementBasket
{
    private const SESSION_KEY = 'public_requirement_basket';

    private const MAX_QUANTITY = 9999;

    private const MAX_LINES = 50;

    public function __construct(private readonly Session $session) {}

    /**
     * @return array<int, int>
     */
    public function items(): array
    {
        $items = $this->session->get(self::SESSION_KEY, []);

        if (! is_array($items)) {
            return [];
        }

        $clean = [];

        foreach ($items as $productId => $quantity) {
            $id = (int) $productId;
            $qty = max(1, min(self::MAX_QUANTITY, (int) $quantity));

            if ($id > 0) {
                $clean[$id] = $qty;
            }
        }

        return $clean;
    }

    public function add(int $productId, int $quantity = 1): void
    {
        if ($productId <= 0) {
            return;
        }

        $product = Product::query()
            ->whereKey($productId)
            ->where('is_active', true)
            ->first();

        if ($product === null) {
            return;
        }

        $items = $this->items();

        if (! isset($items[$productId]) && count($items) >= self::MAX_LINES) {
            return;
        }

        $items[$productId] = min(
            self::MAX_QUANTITY,
            ($items[$productId] ?? 0) + max(1, min(self::MAX_QUANTITY, $quantity)),
        );

        $this->session->put(self::SESSION_KEY, $items);
    }

    public function increment(int $productId): void
    {
        $items = $this->items();

        if (isset($items[$productId])) {
            $items[$productId] = min(self::MAX_QUANTITY, $items[$productId] + 1);
            $this->session->put(self::SESSION_KEY, $items);
        }
    }

    public function decrement(int $productId): void
    {
        $items = $this->items();

        if (isset($items[$productId])) {
            $items[$productId] = max(1, $items[$productId] - 1);
            $this->session->put(self::SESSION_KEY, $items);
        }
    }

    public function remove(int $productId): void
    {
        $items = $this->items();
        unset($items[$productId]);
        $this->session->put(self::SESSION_KEY, $items);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    public function isEmpty(): bool
    {
        return $this->items() === [];
    }

    /**
     * @return Collection<int, array{product: Product, quantity: int}>
     */
    public function lines(): Collection
    {
        $items = $this->items();

        if ($items === []) {
            return collect();
        }

        $products = Product::query()
            ->with(['brand', 'images', 'category.parent.parent'])
            ->whereIn('id', array_keys($items))
            ->get()
            ->keyBy('id');

        $lines = collect();

        foreach ($items as $productId => $quantity) {
            $product = $products->get($productId);

            if ($product !== null) {
                $lines->push([
                    'product' => $product,
                    'quantity' => $quantity,
                ]);
            }
        }

        return $lines;
    }

    public function count(): int
    {
        return $this->lines()->sum('quantity');
    }

    public function rawText(): string
    {
        return $this->lines()
            ->map(function (array $line): string {
                /** @var Product $product */
                $product = $line['product'];
                $code = trim((string) ($product->obrava_sku ?: $product->sku));
                $label = $code !== '' ? $code.' - '.$product->name : $product->name;
                $quantity = (int) $line['quantity'];

                return $quantity.' '.($quantity === 1 ? 'unidad' : 'unidades').' '.$label;
            })
            ->implode("\n");
    }
}
