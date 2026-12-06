<?php

namespace App\Services\SupplierImport\Purity;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Lee la lista de precios mayorista de Comercial Purity Eco SPA (Hoja1).
 *
 * Los precios vienen con IVA incluido y son por empaque, no por unidad.
 * La columna de códigos puede traer varios SKU (tallas) en una sola celda.
 */
final class PurityPriceWorkbook
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const VARIANT_ORDER = ['S', 'M', 'L', 'XL'];

    public function __construct(private readonly string $path) {}

    /**
     * @return list<array{
     *     code: string,
     *     name: string,
     *     variant: ?string,
     *     pack_units: int,
     *     box_units: int,
     *     detail_price: float,
     *     wholesale_price: float,
     *     wholesale_condition: string,
     *     observation: ?string
     * }>
     */
    public function rows(): array
    {
        $zip = new ZipArchive;

        if ($zip->open($this->path) !== true) {
            throw new RuntimeException('No se pudo abrir la lista de precios de Purity Eco.');
        }

        try {
            $shared = $this->sharedStrings($zip);
            $xpath = $this->xpath($zip->getFromName('xl/worksheets/sheet1.xml') ?: '');
            $rows = [];

            foreach ($xpath->query('//m:sheetData/m:row') as $row) {
                /** @var DOMElement $row */
                $cells = $this->cells($xpath, $row, $shared);
                $code = trim((string) ($cells['B'] ?? ''));

                if (preg_match('/\d{3,}/', $code) !== 1) {
                    continue;
                }

                $detailPrice = $this->number($cells['F'] ?? '');
                $wholesalePrice = $this->number($cells['G'] ?? '');
                $name = $this->clean((string) ($cells['C'] ?? ''));

                if ($name === '') {
                    continue;
                }

                foreach ($this->variants($code, $name) as $variant) {
                    $rows[] = [
                        'code' => $variant['code'],
                        'name' => $name,
                        'variant' => $variant['variant'],
                        'pack_units' => (int) $this->number($cells['D'] ?? ''),
                        'box_units' => (int) $this->number($cells['E'] ?? ''),
                        'detail_price' => $detailPrice,
                        'wholesale_price' => $wholesalePrice > 0 ? $wholesalePrice : $detailPrice,
                        'wholesale_condition' => $this->clean((string) ($cells['H'] ?? '')),
                        'observation' => $this->clean((string) ($cells['I'] ?? '')) ?: null,
                    ];
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    private function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $xpath = $this->xpath($xml);
        $strings = [];

        foreach ($xpath->query('//m:si') as $item) {
            /** @var DOMElement $item */
            $text = '';

            foreach ($xpath->query('.//m:t', $item) as $node) {
                $text .= $node->nodeValue;
            }

            $strings[] = $text;
        }

        return $strings;
    }

    private function xpath(string $xml): DOMXPath
    {
        $document = new DOMDocument;
        $document->loadXML($xml);
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('m', self::NS_MAIN);

        return $xpath;
    }

    /**
     * @param  list<string>  $shared
     * @return array<string, string>
     */
    private function cells(DOMXPath $xpath, DOMElement $row, array $shared): array
    {
        $cells = [];

        foreach ($xpath->query('m:c', $row) as $cell) {
            /** @var DOMElement $cell */
            $column = (string) preg_replace('/\d+/', '', (string) $cell->getAttribute('r'));
            $type = (string) $cell->getAttribute('t');
            $value = $xpath->query('m:v', $cell)->item(0)?->nodeValue ?? '';

            if ($type === 's') {
                $value = $shared[(int) $value] ?? '';
            } elseif ($type === 'inlineStr') {
                $value = $xpath->query('m:is//m:t', $cell)->item(0)?->nodeValue ?? '';
            }

            $cells[$column] = $value;
        }

        return $cells;
    }

    /**
     * @return list<array{code: string, variant: ?string}>
     */
    private function variants(string $code, string $name): array
    {
        $codes = preg_split('/[\s,;\/]+/', $code) ?: [];
        $codes = array_values(array_filter(
            array_map('trim', $codes),
            static fn (string $item): bool => preg_match('/^\d{3,}$/', $item) === 1
        ));

        if (count($codes) === 0) {
            return [['code' => $code, 'variant' => null]];
        }

        if (count($codes) === 1) {
            return [['code' => $codes[0], 'variant' => null]];
        }

        $hasSizes = mb_stripos($name, 'talla') !== false && count($codes) <= count(self::VARIANT_ORDER);
        $variants = [];

        foreach ($codes as $index => $item) {
            $variants[] = [
                'code' => $item,
                'variant' => $hasSizes ? (self::VARIANT_ORDER[$index] ?? 'T'.($index + 1)) : null,
            ];
        }

        return $variants;
    }

    private function number(string $value): float
    {
        $value = trim($value);

        if ($value === '' || str_starts_with($value, '#')) {
            return 0.0;
        }

        $value = str_replace(['$', ' '], '', $value);

        // En la planilla los CLP vienen enteros; si hay puntos de miles se quitan.
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $value) === 1) {
            $value = str_replace('.', '', $value);
        }

        $value = str_replace(',', '.', $value);

        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function clean(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }
}
