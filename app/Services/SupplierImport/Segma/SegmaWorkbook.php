<?php

namespace App\Services\SupplierImport\Segma;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Lee la planilla "LP 2026 CFOTO" de SEGMA.
 *
 * La foto no está en la celda: cada fila tiene una forma "Ver documentos"
 * con la URL del producto. Esa URL se extrae del drawing del XLSX.
 */
final class SegmaWorkbook
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const NS_XDR = 'http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing';
    private const NS_A = 'http://schemas.openxmlformats.org/drawingml/2006/main';
    private const NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const NS_REL = 'http://schemas.openxmlformats.org/package/2006/relationships';

    public function __construct(private readonly string $path) {}

    /**
     * @return list<array{row: int, sku: string, name: string, material: string, hardware: string, price: float, family: string, classification: string, url: ?string}>
     */
    public function rows(): array
    {
        $zip = new ZipArchive;

        if ($zip->open($this->path) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo XLSX de SEGMA.');
        }

        try {
            $shared = $this->sharedStrings($zip);
            $cells = $this->cells($zip, $shared);
            $urls = $this->productUrls($zip);

            return $this->mapRows($cells, $urls);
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
        $values = [];

        foreach ($xpath->query('//m:si') as $si) {
            $text = '';

            foreach ($xpath->query('.//m:t', $si) as $node) {
                $text .= $node->nodeValue;
            }

            $values[] = $text;
        }

        return $values;
    }

    /**
     * @param  list<string>  $shared
     * @return array<int, array<string, string>>
     */
    private function cells(ZipArchive $zip, array $shared): array
    {
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');

        if ($xml === false) {
            throw new RuntimeException('El XLSX no tiene la hoja esperada (sheet1).');
        }

        $xpath = $this->xpath($xml);
        $rows = [];

        foreach ($xpath->query('//m:sheetData/m:row') as $row) {
            /** @var DOMElement $row */
            $rowNumber = (int) $row->getAttribute('r');

            foreach ($xpath->query('m:c', $row) as $cell) {
                /** @var DOMElement $cell */
                $reference = (string) $cell->getAttribute('r');
                $column = (string) preg_replace('/\d+/', '', $reference);
                $type = (string) $cell->getAttribute('t');
                $valueNode = $xpath->query('m:v', $cell)->item(0);
                $value = $valueNode?->nodeValue ?? '';

                if ($type === 's') {
                    $value = $shared[(int) $value] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = '';

                    foreach ($xpath->query('.//m:t', $cell) as $node) {
                        $value .= $node->nodeValue;
                    }
                }

                $rows[$rowNumber][$column] = $value;
            }
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    private function productUrls(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/drawings/drawing1.xml');
        $relsXml = $zip->getFromName('xl/drawings/_rels/drawing1.xml.rels');

        if ($xml === false || $relsXml === false) {
            return [];
        }

        $relationships = [];
        $rels = $this->xpath($relsXml);

        foreach ($rels->query('//p:Relationship') as $rel) {
            /** @var DOMElement $rel */
            $relationships[(string) $rel->getAttribute('Id')] = (string) $rel->getAttribute('Target');
        }

        $xpath = $this->xpath($xml);
        $urls = [];

        foreach ($xpath->query('//xdr:twoCellAnchor | //xdr:oneCellAnchor') as $anchor) {
            /** @var DOMElement $anchor */
            $rowNode = $xpath->query('xdr:from/xdr:row', $anchor)->item(0);

            if ($rowNode === null) {
                continue;
            }

            $link = $xpath->query('.//a:hlinkClick', $anchor)->item(0);

            if (! $link instanceof DOMElement) {
                continue;
            }

            $target = $relationships[$link->getAttributeNS(self::NS_R, 'id')] ?? '';

            if (! str_contains($target, '/producto/')) {
                continue;
            }

            $text = '';

            foreach ($xpath->query('.//a:t', $anchor) as $node) {
                $text .= $node->nodeValue;
            }

            // Algunas filas traen el typo "Ver dcumentos".
            if (stripos(trim($text), 'ver doc') === 0) {
                $urls[((int) $rowNode->nodeValue) + 1] = $target;
            }
        }

        return $urls;
    }

    /**
     * @param  array<int, array<string, string>>  $cells
     * @param  array<int, string>  $urls
     * @return list<array{row: int, sku: string, name: string, material: string, hardware: string, price: float, family: string, classification: string, url: ?string}>
     */
    private function mapRows(array $cells, array $urls): array
    {
        $headerRow = null;

        foreach ($cells as $number => $columns) {
            if (mb_strtoupper(trim($columns['B'] ?? '')) === 'SKU') {
                $headerRow = $number;
                break;
            }
        }

        $rows = [];

        foreach ($cells as $number => $columns) {
            if ($headerRow !== null && $number <= $headerRow) {
                continue;
            }

            $sku = trim((string) ($columns['B'] ?? ''));

            if ($sku === '' || mb_strtoupper($sku) === 'SKU') {
                continue;
            }

            $rows[] = [
                'row' => $number,
                'sku' => $sku,
                'name' => trim((string) ($columns['C'] ?? '')),
                'material' => trim((string) ($columns['D'] ?? '')),
                'hardware' => trim((string) ($columns['E'] ?? '')),
                'price' => $this->parsePrice((string) ($columns['F'] ?? '')),
                'family' => trim((string) ($columns['G'] ?? '')),
                'classification' => trim((string) ($columns['J'] ?? '')),
                'url' => $urls[$number] ?? null,
            ];
        }

        return $rows;
    }

    private function parsePrice(string $value): float
    {
        $value = trim(str_replace(['$', ' ', "\u{00A0}"], '', $value));

        if ($value === '') {
            return 0.0;
        }

        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace('.', '', $value);
        }

        $value = str_replace(',', '.', $value);

        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function xpath(string $xml): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);

        try {
            $document->loadXML($xml, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('m', self::NS_MAIN);
        $xpath->registerNamespace('xdr', self::NS_XDR);
        $xpath->registerNamespace('a', self::NS_A);
        $xpath->registerNamespace('r', self::NS_R);
        $xpath->registerNamespace('p', self::NS_REL);

        return $xpath;
    }
}
