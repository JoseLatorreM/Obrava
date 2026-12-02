<?php

namespace App\Services\ProductSync\Contracts;

interface ProductSourceConnector
{
    /**
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array;

    /**
     * @return array<int, array{external_id: string, name: string, parent_external_id?: ?string, description?: ?string}>
     */
    public function fetchCategories(): array;

    /**
     * @return array{items: array<int, array<string, mixed>>, has_more: bool}
     */
    public function fetchProducts(int $page = 1): array;

    /**
     * @param  array<int, string>  $externalIds
     * @return array<string, array{price?: int, stock?: ?int}>
     */
    public function fetchStockAndPrices(array $externalIds): array;
}
