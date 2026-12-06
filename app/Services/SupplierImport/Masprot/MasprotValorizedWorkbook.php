<?php

namespace App\Services\SupplierImport\Masprot;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Lee la hoja "Catalogo interno" del Excel valorizado MASPROT 01-12-2026.
 */
final class MasprotValorizedWorkbook
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const NS_REL = 'http://schemas.openxmlformats.org/package/2006/relationships';
    private const NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public function __construct(private readonly string $path) {}

    /**
     * @return list<array{code: string, quote_sku: string, name: string, family: string, unit: string, list_price: float, cost_35: float, quoted_cost: ?float, base_cost: float, evaluation: string, observation: string}>
     */
    public function rows(): array
    {
        $zip = new ZipArchive;

        if ($zip->open($this->path) !== true) {
            throw new RuntimeException('No se pudo abrir el Excel valorizado de MASPROT.');
        }

        try {
            $shared = $this->sharedStrings($zip);
            $sheetPath = $this->sheetPath($zip, 'Catalogo interno');

            if ($sheetPath === null) {
                return [];
            }

            $xpath = $this->xpath((string) $zip->getFromName($sheetPath));
            $rows = [];
            $headers = [];

            foreach ($xpath->query('//m:sheetData/m:row') as $row) {
                /** @var DOMElement $row */
                $cells = [];

                foreach ($xpath->query('m:c', $row) as $cell) {
                    /** @var DOMElement $cell */
                    $column = (string) preg_replace('/\d+/', '', (string) $cell->getAttribute('r'));
                    $type = (string) $cell->getAttribute('t');
                    $value = $xpath->query('m:v', $cell)->item(0)?->nodeValue ?? '';

                    if ($type === 's') {
                        $value = $shared[(int) $value] ?? '';
                    }

                    $cells[$column] = trim((string) $value);
                }

                if ($headers === []) {
                    if (($cells['A'] ?? '') === 'SKU lista') {
                        $headers = $cells;
                    }

                    continue;
                }

                $code = trim((string) ($cells[$this->column($headers, 'SKU lista')] ?? ''));
                $quoteSku = trim((string) ($cells[$this->column($headers, 'SKU cotización')] ?? ''));

                if ($code === '' && $quoteSku === '') {
                    continue;
                }

                $name = trim((string) ($cells[$this->column($headers, 'Descripción original')] ?? ''));

                if ($name === '') {
                    continue;
                }

                if ($code === 'XXXXXXXXXX') {
                    $code = $this->placeholderCode($name);
                }

                if ($code === '' && $quoteSku === '') {
                    continue;
                }

                $quoted = $this->number($cells[$this->column($headers, 'Costo cotizado neto')] ?? '');
                $base = $this->number($cells[$this->column($headers, 'Costo base neto')] ?? '');
                $cost35 = $this->number($cells[$this->column($headers, 'Costo lista 35%')] ?? '');

                $rows[] = [
                    'code' => $code !== '' ? $code : $quoteSku,
                    'quote_sku' => $quoteSku,
                    'name' => $name,
                    'family' => trim((string) ($cells[$this->column($headers, 'Familia original')] ?? '')),
                    'unit' => trim((string) ($cells[$this->column($headers, 'Presentación')] ?? '')),
                    'list_price' => $this->number($cells[$this->column($headers, 'Lista neta')] ?? ''),
                    'cost_35' => $cost35,
                    'quoted_cost' => $quoted > 0 ? $quoted : null,
                    'base_cost' => $base > 0 ? $base : $cost35,
                    'evaluation' => trim((string) ($cells[$this->column($headers, 'Evaluación')] ?? '')),
                    'observation' => trim((string) ($cells[$this->column($headers, 'Control / observación')] ?? '')),
                ];
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function placeholderCode(string $name): string
    {
        $name = mb_strtoupper($name);

        return match (true) {
            str_contains($name, 'M611') => '2010102499',
            str_contains($name, 'M612') => '2010110299',
            default => '',
        };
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

    /**
     * @param  array<string, string>  $headers
     */
    private function column(array $headers, string $label): string
    {
        foreach ($headers as $column => $value) {
            if ($value === $label) {
                return $column;
            }
        }

        return '';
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
        $xpath->registerNamespace('p', self::NS_REL);
        $xpath->registerNamespace('r', self::NS_R);

        return $xpath;
    }

    private function number(string $value): float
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
}
