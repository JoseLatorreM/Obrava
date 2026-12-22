<?php

namespace App\Services\SupplierImport\Tooltek;

use RuntimeException;

/**
 * Lee el CSV de carga controlada Tooltek (03_ALTA_SOLO_STAGING.csv).
 *
 * El SKU se conserva como texto para no perder ceros a la izquierda.
 */
final class TooltekCsvReader
{
    private const REQUIRED_COLUMNS = [
        'sku',
        'marca',
        'nombre',
        'presentacion',
        'precio_neto_venta_clp',
        'precio_iva_inc_clp',
        'moneda',
        'especificaciones',
        'familia_id',
        'ruta_categoria',
        'division_id',
        'raiz_id',
        'proveedor',
        'estado',
        'publicar',
        'stock',
        'pagina',
        'pagina_pdf',
        'referencia',
        'qr_serie',
        'imagen_url',
        'estado_imagen',
        'estado_precio',
        'estado_sku_pdf',
        'accion',
    ];

    /**
     * @return list<array{
     *     line: int,
     *     sku: string,
     *     brand: string,
     *     name: string,
     *     presentation: string,
     *     net_price: int,
     *     gross_price: int,
     *     currency: string,
     *     specs: string,
     *     family_code: string,
     *     category_path: string,
     *     division_code: string,
     *     root_code: string,
     *     supplier_code: string,
     *     status: string,
     *     publish: int,
     *     stock_label: string,
     *     page: string,
     *     pdf_page: string,
     *     reference: string,
     *     series_qr: string,
     *     image_url: string,
     *     image_status: string,
     *     price_status: string,
     *     sku_pdf_status: string,
     *     action: string
     * }>
     */
    public function rows(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('No se pudo abrir el CSV de Tooltek.');
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '\\');

            if ($header === false) {
                return [];
            }

            $header = array_map(
                static fn (string $value): string => trim(str_replace("\xEF\xBB\xBF", '', $value)),
                $header,
            );

            $this->assertHeader($header);

            $rows = [];
            $line = 1;

            while (($values = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                $line++;

                if ($values === [] || $values === [null]) {
                    continue;
                }

                $values = array_pad($values, count($header), '');
                $data = array_combine($header, array_slice($values, 0, count($header)));

                if ($data === false) {
                    continue;
                }

                $rows[] = [
                    'line' => $line,
                    'sku' => trim((string) ($data['sku'] ?? '')),
                    'brand' => trim((string) ($data['marca'] ?? '')),
                    'name' => trim((string) ($data['nombre'] ?? '')),
                    'presentation' => trim((string) ($data['presentacion'] ?? '')),
                    'net_price' => $this->integer($data['precio_neto_venta_clp'] ?? null),
                    'gross_price' => $this->integer($data['precio_iva_inc_clp'] ?? null),
                    'currency' => trim((string) ($data['moneda'] ?? '')),
                    'specs' => trim((string) ($data['especificaciones'] ?? '')),
                    'family_code' => trim((string) ($data['familia_id'] ?? '')),
                    'category_path' => trim((string) ($data['ruta_categoria'] ?? '')),
                    'division_code' => trim((string) ($data['division_id'] ?? '')),
                    'root_code' => trim((string) ($data['raiz_id'] ?? '')),
                    'supplier_code' => trim((string) ($data['proveedor'] ?? '')),
                    'status' => trim((string) ($data['estado'] ?? '')),
                    'publish' => $this->integer($data['publicar'] ?? null),
                    'stock_label' => trim((string) ($data['stock'] ?? '')),
                    'page' => trim((string) ($data['pagina'] ?? '')),
                    'pdf_page' => trim((string) ($data['pagina_pdf'] ?? '')),
                    'reference' => trim((string) ($data['referencia'] ?? '')),
                    'series_qr' => trim((string) ($data['qr_serie'] ?? '')),
                    'image_url' => trim((string) ($data['imagen_url'] ?? '')),
                    'image_status' => trim((string) ($data['estado_imagen'] ?? '')),
                    'price_status' => trim((string) ($data['estado_precio'] ?? '')),
                    'sku_pdf_status' => trim((string) ($data['estado_sku_pdf'] ?? '')),
                    'action' => trim((string) ($data['accion'] ?? '')),
                ];
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  list<string>  $header
     */
    private function assertHeader(array $header): void
    {
        $missing = array_values(array_diff(self::REQUIRED_COLUMNS, $header));

        if ($missing !== []) {
            throw new RuntimeException('Faltan columnas en el CSV Tooltek: '.implode(', ', $missing));
        }
    }

    private function integer(mixed $value): int
    {
        $value = trim((string) $value);

        return is_numeric($value) ? (int) $value : 0;
    }
}
