<?php

namespace App\Services\ProductSync\Connectors;

use App\Models\ApiSource;
use App\Services\ProductSync\Contracts\ProductSourceConnector;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class GenericRestConnector implements ProductSourceConnector
{
    public function __construct(
        private readonly ApiSource $source,
    ) {}

    /**
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        $endpoint = $this->setting('products_endpoint', '/products');

        try {
            $response = $this->client()->get($endpoint, [
                $this->setting('page_param', 'page') => 1,
                $this->setting('per_page_param', 'per_page') => 1,
            ]);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'message' => 'Conexión exitosa (HTTP '.$response->status().').',
                ];
            }

            return [
                'ok' => false,
                'message' => 'La API respondió con HTTP '.$response->status().'.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Error de conexión: '.$e->getMessage(),
            ];
        }
    }

    /**
     * @return array<int, array{external_id: string, name: string, parent_external_id?: ?string, description?: ?string}>
     */
    public function fetchCategories(): array
    {
        $endpoint = $this->setting('categories_endpoint');

        if (! $endpoint) {
            return [];
        }

        $response = $this->client()->get($endpoint)->throw()->json();
        $itemsPath = $this->setting('categories_items_path', 'data');
        $rawItems = $itemsPath ? Arr::get($response, $itemsPath, []) : $response;

        if (! is_array($rawItems)) {
            return [];
        }

        $map = $this->setting('category_map', []);
        $categories = [];

        foreach ($rawItems as $raw) {
            if (! is_array($raw)) {
                continue;
            }

            $externalId = (string) Arr::get($raw, $map['external_id'] ?? 'id', '');
            $name = (string) Arr::get($raw, $map['name'] ?? 'name', '');

            if ($externalId === '' || $name === '') {
                continue;
            }

            $categories[] = [
                'external_id' => $externalId,
                'name' => $name,
                'parent_external_id' => Arr::get($raw, $map['parent_external_id'] ?? 'parent_id'),
                'description' => Arr::get($raw, $map['description'] ?? 'description'),
            ];
        }

        return $categories;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, has_more: bool}
     */
    public function fetchProducts(int $page = 1): array
    {
        $endpoint = $this->setting('products_endpoint', '/products');
        $perPage = (int) $this->setting('per_page', 100);

        $response = $this->client()->get($endpoint, [
            $this->setting('page_param', 'page') => $page,
            $this->setting('per_page_param', 'per_page') => $perPage,
        ])->throw()->json();

        $itemsPath = $this->setting('products_items_path', 'data');
        $rawItems = $itemsPath ? Arr::get($response, $itemsPath, []) : $response;

        if (! is_array($rawItems)) {
            $rawItems = [];
        }

        $map = $this->setting('product_map', []);
        $items = [];

        foreach ($rawItems as $raw) {
            if (! is_array($raw)) {
                continue;
            }

            $externalId = (string) Arr::get($raw, $map['external_id'] ?? 'id', '');
            $name = (string) Arr::get($raw, $map['name'] ?? 'name', '');

            if ($externalId === '' || $name === '') {
                continue;
            }

            $rawPrice = (float) Arr::get($raw, $map['price'] ?? 'price', 0);
            $price = $this->normalizePrice($rawPrice);

            $rawImages = Arr::get($raw, $map['images'] ?? 'images', []);
            if (is_string($rawImages) && $rawImages !== '') {
                $rawImages = [$rawImages];
            }

            $rawStock = Arr::get($raw, $map['stock'] ?? 'stock');

            $items[] = [
                'external_id' => $externalId,
                'sku' => Arr::get($raw, $map['sku'] ?? 'sku'),
                'name' => $name,
                'short_description' => Arr::get($raw, $map['short_description'] ?? 'short_description'),
                'description' => Arr::get($raw, $map['description'] ?? 'description'),
                'price' => $price,
                'stock' => $rawStock !== null ? (int) $rawStock : null,
                'unit' => (string) Arr::get($raw, $map['unit'] ?? 'unit', 'unidad'),
                'category_external_id' => Arr::get($raw, $map['category_external_id'] ?? 'category_id'),
                'brand' => Arr::get($raw, $map['brand'] ?? 'brand'),
                'images' => is_array($rawImages) ? $rawImages : [],
                'attributes' => is_array(Arr::get($raw, $map['attributes'] ?? 'attributes', []))
                    ? Arr::get($raw, $map['attributes'] ?? 'attributes', [])
                    : [],
            ];
        }

        $hasMorePath = $this->setting('has_more_path');
        if ($hasMorePath) {
            $hasMore = (bool) Arr::get($response, $hasMorePath, false);
        } else {
            $lastPage = Arr::get($response, 'meta.last_page') ?? Arr::get($response, 'last_page');
            $hasMore = $lastPage !== null ? $page < (int) $lastPage : count($rawItems) >= $perPage;
        }

        return [
            'items' => $items,
            'has_more' => $hasMore,
        ];
    }

    /**
     * @param  array<int, string>  $externalIds
     * @return array<string, array{price?: int, stock?: ?int}>
     */
    public function fetchStockAndPrices(array $externalIds): array
    {
        $stockEndpoint = $this->setting('stock_endpoint');

        if (! $stockEndpoint) {
            $result = [];
            $page = 1;
            do {
                $batch = $this->fetchProducts($page);
                foreach ($batch['items'] as $item) {
                    if (in_array($item['external_id'], $externalIds, true)) {
                        $result[$item['external_id']] = [
                            'price' => (int) $item['price'],
                            'stock' => $item['stock'],
                        ];
                    }
                }
                $page++;
            } while ($batch['has_more'] && $page <= 50);

            return $result;
        }

        $response = $this->client()->post($stockEndpoint, ['ids' => $externalIds])->throw()->json();
        $itemsPath = $this->setting('stock_items_path', 'data');
        $rawItems = $itemsPath ? Arr::get($response, $itemsPath, []) : $response;
        $map = $this->setting('product_map', []);

        $result = [];
        foreach ((array) $rawItems as $raw) {
            if (! is_array($raw)) {
                continue;
            }

            $externalId = (string) Arr::get($raw, $map['external_id'] ?? 'id', '');
            if ($externalId === '') {
                continue;
            }

            $result[$externalId] = [
                'price' => $this->normalizePrice((float) Arr::get($raw, $map['price'] ?? 'price', 0)),
                'stock' => Arr::get($raw, $map['stock'] ?? 'stock') !== null
                    ? (int) Arr::get($raw, $map['stock'] ?? 'stock')
                    : null,
            ];
        }

        return $result;
    }

    private function normalizePrice(float $rawPrice): int
    {
        $includesTax = (bool) $this->setting('price_includes_tax', true);
        $taxRate = (float) $this->setting('tax_rate', 19);
        $margin = (float) $this->setting('margin_percent', 0);

        $price = $rawPrice;

        if (! $includesTax) {
            $price *= (1 + ($taxRate / 100));
        }

        if ($margin > 0) {
            $price *= (1 + ($margin / 100));
        }

        return max(0, (int) round($price));
    }

    private function client(): PendingRequest
    {
        $request = Http::baseUrl((string) $this->source->base_url)
            ->acceptJson()
            ->timeout((int) $this->setting('timeout', 20))
            ->retry(2, 500);

        $credentials = $this->source->credentials ?? [];

        return match ($this->source->auth_type) {
            'bearer' => $request->withToken((string) ($credentials['token'] ?? '')),
            'api_key' => $request->withHeader(
                (string) ($credentials['header'] ?? 'X-API-Key'),
                (string) ($credentials['api_key'] ?? '')
            ),
            'basic' => $request->withBasicAuth(
                (string) ($credentials['username'] ?? ''),
                (string) ($credentials['password'] ?? '')
            ),
            default => $request,
        };
    }

    private function setting(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->source->settings ?? [], $key, $default);
    }
}
