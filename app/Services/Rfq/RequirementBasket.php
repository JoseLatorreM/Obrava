<?php

namespace App\Services\Rfq;

use App\Models\Company;
use App\Models\Product;
use App\Support\Units;
use Illuminate\Contracts\Session\Session;

/**
 * Borrador de requerimiento multi-línea por empresa.
 *
 * Vive en la sesión del portal para que el usuario prepare su solicitud
 * mientras navega el catálogo. Cada línea puede venir de un producto del
 * catálogo o escribirse a mano; el borrador nunca fija precios de venta.
 */
final class RequirementBasket
{
    private const SESSION_PREFIX = 'b2b_basket_';

    private const MAX_LINES = 200;

    public function __construct(
        private readonly Session $session,
    ) {}

    /**
     * @return list<array{key: string, product_id: ?int, sku: ?string, name: string, unit: string, unit_net: int, quantity: int}>
     */
    public function items(Company $company): array
    {
        $items = [];

        foreach ($this->rawBasket($company) as $key => $item) {
            $items[] = $this->normalize((string) $key, (array) $item);
        }

        return $items;
    }

    public function addProduct(Company $company, Product $product, int $quantity, bool $canViewPrices): void
    {
        $this->add($company, [
            'key' => 'p:'.$product->id,
            'product_id' => $product->id,
            'sku' => $product->obrava_sku ?: $product->sku,
            'name' => (string) $product->name,
            'unit' => Units::normalize($product->unit),
            'unit_net' => $canViewPrices ? (int) $product->price : 0,
            'quantity' => max(1, $quantity),
        ]);
    }

    public function addLine(Company $company, ?string $sku, string $name, string $unit, int $quantity): void
    {
        $sku = $this->cleanSku($sku);
        $name = trim($name);
        $unit = Units::normalize($unit);
        $key = 'm:'.substr(sha1(mb_strtolower(($sku ?? '').'|'.$name.'|'.$unit)), 0, 16);

        $this->add($company, [
            'key' => $key,
            'product_id' => null,
            'sku' => $sku,
            'name' => $name,
            'unit' => $unit,
            'unit_net' => 0,
            'quantity' => max(1, $quantity),
        ]);
    }

    public function updateQuantity(Company $company, string $key, int $quantity): void
    {
        $basket = $this->rawBasket($company);

        if (! array_key_exists($key, $basket)) {
            return;
        }

        if ($quantity <= 0) {
            unset($basket[$key]);
        } else {
            $basket[$key]['quantity'] = min(10000, $quantity);
        }

        $this->session->put($this->sessionKey($company), $basket);
    }

    public function remove(Company $company, string $key): void
    {
        $basket = $this->rawBasket($company);
        unset($basket[$key]);
        $this->session->put($this->sessionKey($company), $basket);
    }

    public function clear(Company $company): void
    {
        $this->session->forget($this->sessionKey($company));
    }

    public function count(Company $company): int
    {
        return array_sum(array_column($this->items($company), 'quantity'));
    }

    public function subtotalNet(Company $company): int
    {
        $subtotal = 0;

        foreach ($this->items($company) as $item) {
            $subtotal += $item['unit_net'] * $item['quantity'];
        }

        return $subtotal;
    }

    /**
     * Texto determinístico que consume `RfqIntakeService`: cantidad, unidad,
     * código y descripción por línea.
     */
    public function rawText(Company $company): string
    {
        $lines = [];

        foreach ($this->items($company) as $item) {
            $parts = array_filter([
                (string) $item['quantity'],
                $item['unit'],
                $item['sku'],
                preg_replace('/\s+/u', ' ', $item['name']),
            ], fn ($part): bool => is_string($part) && trim($part) !== '');

            if ($parts !== []) {
                $lines[] = implode(' ', $parts);
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Copia líneas de una orden o cotización anterior al borrador actual.
     *
     * Si el producto sigue vigente se usa su precio actual; si ya no está,
     * queda como línea manual para que abastecimiento la revise.
     *
     * @param  iterable<int, array{product_id?: ?int, sku?: ?string, name: string, unit?: ?string, quantity: int}>  $lines
     * @return int Número de líneas copiadas
     */
    public function seed(Company $company, iterable $lines, bool $canViewPrices): int
    {
        $copied = 0;
        $products = [];

        foreach ($lines as $line) {
            $quantity = max(1, (int) ($line['quantity'] ?? 1));
            $product = $this->findProduct($line, $products);

            if ($product instanceof Product) {
                $this->addProduct($company, $product, $quantity, $canViewPrices);
            } else {
                $this->addLine(
                    $company,
                    $line['sku'] ?? null,
                    (string) ($line['name'] ?? ''),
                    (string) ($line['unit'] ?? 'unidad'),
                    $quantity,
                );
            }

            $copied++;
        }

        return $copied;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function add(Company $company, array $item): void
    {
        $basket = $this->rawBasket($company);

        if (isset($basket[$item['key']])) {
            $current = (int) ($basket[$item['key']]['quantity'] ?? $basket[$item['key']]['qty'] ?? 0);
            $basket[$item['key']]['quantity'] = min(10000, $current + $item['quantity']);

            $this->session->put($this->sessionKey($company), $basket);

            return;
        }

        if (count($basket) >= self::MAX_LINES) {
            return;
        }

        $basket[$item['key']] = $item;
        $this->session->put($this->sessionKey($company), $basket);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function rawBasket(Company $company): array
    {
        $basket = $this->session->get($this->sessionKey($company), []);

        return is_array($basket) ? $basket : [];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{key: string, product_id: ?int, sku: ?string, name: string, unit: string, unit_net: int, quantity: int}
     */
    private function normalize(string $key, array $item): array
    {
        $productId = $item['product_id'] ?? (ctype_digit($key) ? (int) $key : null);

        return [
            'key' => (string) ($item['key'] ?? $key),
            'product_id' => $productId !== null ? (int) $productId : null,
            'sku' => $this->cleanSku($item['sku'] ?? $item['obrava_sku'] ?? null),
            'name' => trim((string) ($item['name'] ?? '')),
            'unit' => Units::normalize($item['unit'] ?? null),
            'unit_net' => (int) ($item['unit_net'] ?? 0),
            'quantity' => max(1, (int) ($item['quantity'] ?? $item['qty'] ?? 1)),
        ];
    }

    /**
     * @param  array<string, mixed>  $line
     * @param  array<string, Product|null>  $cache
     */
    private function findProduct(array $line, array &$cache): ?Product
    {
        $productId = isset($line['product_id']) ? (int) $line['product_id'] : null;
        $sku = $this->cleanSku($line['sku'] ?? null);

        if ($productId !== null) {
            $cacheKey = 'id:'.$productId;
            $cache[$cacheKey] ??= Product::where('is_active', true)->find($productId);

            if ($cache[$cacheKey] instanceof Product) {
                return $cache[$cacheKey];
            }
        }

        if ($sku !== null) {
            $cacheKey = 'sku:'.$sku;
            $cache[$cacheKey] ??= Product::where('is_active', true)
                ->where(function ($query) use ($sku): void {
                    $query->where('obrava_sku', $sku)->orWhere('sku', $sku)->orWhere('mpn', $sku);
                })
                ->first();

            return $cache[$cacheKey] ?? null;
        }

        return null;
    }

    private function cleanSku(mixed $sku): ?string
    {
        $value = strtoupper(trim((string) $sku));

        if ($value === '') {
            return null;
        }

        return mb_substr(preg_replace('/[^A-Z0-9\-\.\_]/', '', $value) ?: '', 0, 60) ?: null;
    }

    private function sessionKey(Company $company): string
    {
        return self::SESSION_PREFIX.$company->id;
    }
}
