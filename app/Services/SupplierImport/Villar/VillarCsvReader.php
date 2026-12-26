<?php

namespace App\Services\SupplierImport\Villar;

use RuntimeException;
use App\Support\CatalogTextSanitizer;

/**
 * Lee el CSV normalizado de Villar/O'Higgins (lista 2026-11-27).
 */
final class VillarCsvReader
{
    /**
     * @return list<array{
     *   sku: string, name: string, description: string, brand: string, mpn: ?string, gtin: ?string,
     *   category: string, categories: string, list_price: float, stock_total: int, stock_enea: int,
     *   stock_alameda: int, image: ?string, ficha: ?string, url: ?string, estado_comercial: ?string,
     *   fecha_corte: ?string
     * }>
     */
    public function rows(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('No se pudo abrir el CSV de Villar.');
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '\\');

            if ($header === false) {
                return [];
            }

            $header = array_map(static function (string $value): string {
                $value = str_replace("\xEF\xBB\xBF", '', $value);

                return trim($value);
            }, $header);

            $rows = [];

            while (($values = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                if ($values === [] || $values === [null]) {
                    continue;
                }

                $values = array_pad($values, count($header), '');
                $data = array_combine($header, array_slice($values, 0, count($header)));

                if ($data === false) {
                    continue;
                }

                $sku = trim((string) ($data['sku'] ?? ''));

                if ($sku === '') {
                    continue;
                }

                $listPrice = $this->number((string) ($data['precio_archivo_clp'] ?? ''));

                if ($listPrice <= 0) {
                    $listPrice = $this->money((string) ($data['price'] ?? ''));
                }

                $stockEnea = (int) $this->number((string) ($data['stock_enea'] ?? ''));
                $stockAlameda = (int) $this->number((string) ($data['stock_alameda'] ?? ''));
                $stockTotal = (int) $this->number((string) ($data['stock_total_archivo'] ?? ''));

                if ($stockTotal <= 0 && ($stockEnea > 0 || $stockAlameda > 0)) {
                    $stockTotal = $stockEnea + $stockAlameda;
                }

                $categories = trim((string) ($data['categories'] ?? ''));

                $rows[] = [
                    'sku' => $sku,
                    'name' => CatalogTextSanitizer::cleanName(trim((string) ($data['name'] ?? '')) ?: trim((string) ($data['short_description'] ?? ''))),
                    'description' => CatalogTextSanitizer::clean(trim((string) ($data['description'] ?? ''))),
                    'brand' => CatalogTextSanitizer::cleanName(trim((string) ($data['marca'] ?? ''))),
                    'mpn' => $this->nullable($data['codigo_fabricante'] ?? null),
                    'gtin' => $this->nullable($data['ean'] ?? null),
                    'category' => $this->categoryName($categories),
                    'categories' => $categories,
                    'list_price' => $listPrice,
                    'stock_total' => $stockTotal,
                    'stock_enea' => $stockEnea,
                    'stock_alameda' => $stockAlameda,
                    'image' => $this->imageUrl($this->nullable($data['image'] ?? null)),
                    'ficha' => $this->secureUrl($this->nullable($data['ficha'] ?? null)),
                    'url' => $this->secureUrl($this->nullable($data['url_key'] ?? null)),
                    'estado_comercial' => $this->nullable($data['estado_comercial'] ?? null),
                    'fecha_corte' => $this->nullable($data['fecha_corte'] ?? null),
                ];
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    private function categoryName(string $categories): string
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $categories))));

        if ($parts === []) {
            return 'Hermanos Villar';
        }

        $generic = ['foh', 'importado', 'nacional'];

        $parts = array_values(array_filter(
            $parts,
            static fn (string $part): bool => ! in_array(mb_strtolower($part), $generic, true),
        ));

        return $parts[1] ?? $parts[0] ?? 'Hermanos Villar';
    }

    private function money(string $value): float
    {
        return $this->number(str_replace(['$', ' '], '', $value));
    }

    private function number(string $value): float
    {
        $value = trim(str_replace("\u{00A0}", '', $value));

        if ($value === '') {
            return 0.0;
        }

        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace('.', '', $value);
        }

        $value = str_replace(',', '.', $value);

        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    /**
     * El CSV de Villar trae algunas URLs de imagen truncadas (p. ej.
     * `.../media/catalog/product`); sin nombre de archivo no sirven.
     */
    private function imageUrl(?string $url): ?string
    {
        $url = $this->secureUrl($url);

        if ($url === null) {
            return null;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        $base = basename($path);

        return $base !== '' && str_contains($base, '.') ? $url : null;
    }

    private function secureUrl(?string $url): ?string
    {
        if ($url !== null && str_starts_with($url, 'http://')) {
            return 'https://'.substr($url, 7);
        }

        return $url;
    }
}
