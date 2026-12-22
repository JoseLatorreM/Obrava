<?php

namespace App\Services\SupplierImport\Tooltek;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Lee solo la hoja privada de ofertas del Excel 02 de Tooltek.
 *
 * Los costos y descuentos del proveedor nunca salen de backend: este lector
 * únicamente entrega los valores internos que necesita el importador.
 */
final class TooltekPrivateWorkbook
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const NS_REL = 'http://schemas.openxmlformats.org/package/2006/relationships';

    private const NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const SHEET_NAME = 'OFERTAS_SOLO_BACKEND';

    private const REQUIRED_HEADERS = [
        'sku',
        'costo_neto_presentacion_clp',
        'precio_neto_venta_clp',
    ];

    public function __construct(private readonly string $path) {}

    /**
     * @return array<string, array{cost_net: float, public_price: float, discount_fraction: float}>
     */
    public function rows(): array
    {
        $zip = new ZipArchive;

        if ($zip->open($this->path) !== true) {
            throw new RuntimeException('No se pudo abrir el Excel privado de costos Tooltek.');
        }

        try {
            $shared = $this->sharedStrings($zip);
            $sheetPath = $this->sheetPath($zip, self::SHEET_NAME);

            if ($sheetPath === null) {
                throw new RuntimeException('No se encontró la hoja '.self::SHEET_NAME.' en el Excel Tooltek.');
            }

            $xpath = $this->xpath((string) $zip->getFromName($sheetPath));
            $headers = [];
            $rows = [];

            foreach ($xpath->query('//m:sheetData/m:row') as $row) {
                /** @var DOMElement $row */
                $cells = $this->cells($xpath, $row, $shared);

                if ($headers === []) {
                    $headers = $this->headers($cells);

                    continue;
                }

                $data = [];

                foreach ($headers as $column => $name) {
                    $data[$name] = $cells[$column] ?? '';
                }

                $sku = trim((string) ($data['sku'] ?? ''));

                if ($sku === '') {
                    continue;
                }

                $rows[$sku] = [
                    'cost_net' => $this->number($data['costo_neto_presentacion_clp'] ?? ''),
                    'public_price' => $this->number($data['precio_neto_venta_clp'] ?? ''),
                    'discount_fraction' => $this->number($data['descuento_compra'] ?? ''),
                ];
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  array<string, string>  $cells
     * @return array<string, string>
     */
    private function headers(array $cells): array
    {
        $headers = [];

        foreach ($cells as $column => $value) {
            $name = trim($value);

            if ($name !== '') {
                $headers[$column] = $name;
            }
        }

        $missing = array_values(array_diff(self::REQUIRED_HEADERS, array_values($headers)));

        if ($missing !== []) {
            throw new RuntimeException('Faltan columnas privadas en Tooltek: '.implode(', ', $missing));
        }

        return $headers;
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
                $text = '';

                foreach ($xpath->query('m:is//m:t', $cell) as $node) {
                    $text .= $node->nodeValue;
                }

                $value = $text;
            }

            $cells[$column] = trim((string) $value);
        }

        return $cells;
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

    private function sheetPath(ZipArchive $zip, string $name): ?string
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbook === false || $rels === false) {
            return null;
        }

        $relationships = [];
        $relsXpath = $this->xpath($rels);
        $relsXpath->registerNamespace('p', self::NS_REL);

        foreach ($relsXpath->query('//p:Relationship') as $rel) {
            /** @var DOMElement $rel */
            $relationships[(string) $rel->getAttribute('Id')] = (string) $rel->getAttribute('Target');
        }

        $xpath = $this->xpath($workbook);

        foreach ($xpath->query('//m:sheets/m:sheet') as $sheet) {
            /** @var DOMElement $sheet */
            if ((string) $sheet->getAttribute('name') !== $name) {
                continue;
            }

            $target = $relationships[$sheet->getAttributeNS(self::NS_R, 'id')] ?? '';
            $target = ltrim($target, '/');

            return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
        }

        return null;
    }
}
