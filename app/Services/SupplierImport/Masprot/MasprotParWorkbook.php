<?php

namespace App\Services\SupplierImport\Masprot;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Lee la lista PAR 35% de MASPROT (Hoja1).
 */
final class MasprotParWorkbook
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public function __construct(private readonly string $path) {}

    /**
     * @return list<array{code: string, name: string, par_price: float, net_price: ?float}>
     */
    public function rows(): array
    {
        $zip = new ZipArchive;

        if ($zip->open($this->path) !== true) {
            throw new RuntimeException('No se pudo abrir el Excel PAR de MASPROT.');
        }

        try {
            $shared = $this->sharedStrings($zip);
            $xpath = $this->xpath($zip->getFromName('xl/worksheets/sheet1.xml') ?: '');
            $rows = [];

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

                $code = $cells['A'] ?? '';

                if (preg_match('/^\d{8,}$/', $code) !== 1) {
                    continue;
                }

                $par = $this->number($cells['C'] ?? '');
                $net = $this->number($cells['D'] ?? '');

                $rows[] = [
                    'code' => $code,
                    'name' => $cells['B'] ?? '',
                    'par_price' => $par,
                    'net_price' => $net > 0 ? $net : null,
                ];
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
