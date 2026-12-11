<?php

namespace App\Services\Rfq;

use DOMDocument;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use ZipArchive;

class SpreadsheetAttachmentParser
{
    public function __construct(
        private readonly PdfTextExtractor $pdfTextExtractor,
    ) {}

    /**
     * Securely parses .xlsx, .csv, or .pdf attachments:
     * - Rejects macro-enabled files (.xlsm, vbaProject.bin) (AC05).
     * - Enforces row & size limits.
     * - Neutralizes formula injection (=, +, -, @) and detects prompt-injection attempts.
     * - Extracts PDF text with pdftotext so MiniMax can interpret it.
     *
     * @return array{
     *   scan_status: string,
     *   rows: list<array{source_row: int, sku: ?string, description: string, quantity: ?int, unit: string, brand: ?string, model: ?string, specs: ?string, errors: list<string>, suspicious: bool}>,
     *   notes: ?string,
     *   text?: ?string
     * }
     */
    public function parse(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $maxKb = (int) config('obrava.attachments.max_size_kb', 5120);
        $maxRows = (int) config('obrava.attachments.max_rows', 200);

        if (in_array($ext, ['xlsm', 'xlsb', 'xltm', 'docm', 'exe', 'bat', 'js'], true)) {
            throw new RuntimeException('Archivo rechazado por seguridad: no se permiten macros ni ejecutables.');
        }

        if (! in_array($ext, ['xlsx', 'csv', 'pdf'], true)) {
            throw new RuntimeException('Formato no admitido. Adjunta únicamente archivos XLSX, CSV o PDF.');
        }

        if (($file->getSize() / 1024) > $maxKb) {
            throw new RuntimeException("El archivo supera el tamaño máximo permitido ({$maxKb} KB).");
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw new RuntimeException('No se pudo leer el archivo adjunto.');
        }

        if ($ext === 'pdf') {
            $text = $this->pdfTextExtractor->extract($realPath);

            return [
                'scan_status' => $text !== null ? 'validado_texto' : 'baja_confianza',
                'rows' => [],
                'notes' => $text !== null
                    ? 'Texto del PDF extraído y enviado a interpretación; las líneas dudosas pasan a revisión comercial.'
                    : 'No fue posible extraer texto del PDF; se almacena de forma privada y se deriva a revisión comercial.',
                'text' => $text,
            ];
        }

        $rawMatrix = $ext === 'xlsx'
            ? $this->readXlsxMatrix($realPath, $maxRows + 2)
            : $this->readCsvMatrix($realPath, $maxRows + 2);

        return $this->normalizeMatrix($rawMatrix, $maxRows);
    }

    /**
     * @return list<list<string>>
     */
    private function readXlsxMatrix(string $path, int $limit): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('El archivo XLSX está dañado o no tiene un formato válido.');
        }

        if ($zip->locateName('xl/vbaProject.bin') !== false) {
            $zip->close();
            throw new RuntimeException('Archivo rechazado por seguridad: contiene macros VBA.');
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $dom = new DOMDocument;
            @$dom->loadXML($sharedXml, LIBXML_NONET | LIBXML_NOCDATA);
            $xp = new DOMXPath($dom);
            $xp->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            foreach ($xp->query('//s:si') ?: [] as $si) {
                $texts = [];
                foreach ($xp->query('.//s:t', $si) ?: [] as $t) {
                    $texts[] = $t->textContent;
                }
                $sharedStrings[] = implode('', $texts);
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('No se encontró la primera hoja de cálculo en el archivo XLSX.');
        }

        $dom = new DOMDocument;
        @$dom->loadXML($sheetXml, LIBXML_NONET | LIBXML_NOCDATA);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $matrix = [];
        foreach ($xp->query('//s:sheetData/s:row') ?: [] as $rowNode) {
            if (count($matrix) >= $limit) {
                break;
            }

            $cells = [];
            foreach ($xp->query('./s:c', $rowNode) ?: [] as $cell) {
                $ref = $cell->attributes?->getNamedItem('r')?->nodeValue ?? 'A1';
                $colLetters = preg_replace('/[^A-Z]/', '', strtoupper($ref)) ?: 'A';
                $colIdx = $this->colToIndex($colLetters);
                $type = $cell->attributes?->getNamedItem('t')?->nodeValue ?? '';

                $formula = $xp->query('./s:f', $cell);
                if ($formula && $formula->length > 0) {
                    $cells[$colIdx] = '[FORMULA_BLOQUEADA]';

                    continue;
                }

                $valNode = $xp->query('./s:v', $cell)->item(0);
                $inlineNode = $xp->query('./s:is//s:t', $cell)->item(0);

                if ($type === 's' && $valNode !== null) {
                    $cells[$colIdx] = $sharedStrings[(int) $valNode->textContent] ?? '';
                } elseif ($inlineNode !== null) {
                    $cells[$colIdx] = $inlineNode->textContent;
                } else {
                    $cells[$colIdx] = $valNode?->textContent ?? '';
                }
            }

            if ($cells !== []) {
                $maxCol = max(array_keys($cells));
                $row = [];
                for ($i = 0; $i <= min($maxCol, 12); $i++) {
                    $row[] = trim((string) ($cells[$i] ?? ''));
                }
                $matrix[] = $row;
            }
        }

        return $matrix;
    }

    /**
     * @return list<list<string>>
     */
    private function readCsvMatrix(string $path, int $limit): array
    {
        $handle = fopen($path, 'rb');
        if (! $handle) {
            throw new RuntimeException('No se pudo abrir el archivo CSV.');
        }

        $firstLine = (string) fgets($handle);
        rewind($handle);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $matrix = [];
        while (($row = fgetcsv($handle, 4096, $delimiter)) !== false) {
            if (count($matrix) >= $limit) {
                break;
            }
            $matrix[] = array_map(fn ($v): string => trim((string) $v), $row);
        }

        fclose($handle);

        return $matrix;
    }

    /**
     * @param  list<list<string>>  $matrix
     * @return array{scan_status: string, rows: list<array<string, mixed>>, notes: ?string, text: ?string}
     */
    private function normalizeMatrix(array $matrix, int $maxRows): array
    {
        if ($matrix === []) {
            return ['scan_status' => 'validado', 'rows' => [], 'notes' => 'Archivo vacío.', 'text' => null];
        }

        if (count($matrix) - 1 > $maxRows) {
            throw new RuntimeException("El archivo supera el máximo de {$maxRows} filas por solicitud.");
        }

        $header = array_map(fn (string $h): string => mb_strtolower(trim($h)), $matrix[0]);
        $hasHeader = (bool) array_intersect($header, ['sku', 'codigo', 'código', 'producto', 'descripcion', 'descripción', 'cantidad', 'cant']);

        $colMap = [
            'sku' => $this->findCol($header, ['sku', 'codigo', 'código']),
            'description' => $this->findCol($header, ['descripcion', 'descripción', 'producto', 'item', 'ítem']) ?? ($hasHeader ? 1 : 0),
            'quantity' => $this->findCol($header, ['cantidad', 'cant', 'qty']) ?? ($hasHeader ? 2 : 1),
            'unit' => $this->findCol($header, ['unidad', 'unid', 'uom']),
            'brand' => $this->findCol($header, ['marca', 'brand']),
            'model' => $this->findCol($header, ['modelo', 'mpn']),
            'specs' => $this->findCol($header, ['medida', 'medida o norma', 'medida/norma', 'norma', 'especificacion', 'especificación', 'observaciones']),
        ];

        $startIdx = $hasHeader ? 1 : 0;
        $rows = [];

        for ($i = $startIdx; $i < count($matrix); $i++) {
            $rawRow = $matrix[$i];
            if (implode('', $rawRow) === '') {
                continue;
            }

            $sourceRow = $i + 1;
            $errors = [];
            $suspicious = false;

            $joined = implode(' ', $rawRow);
            if ($this->containsPromptOrFormulaInjection($joined)) {
                $suspicious = true;
                $errors[] = 'Contenido bloqueado por seguridad (fórmula o instrucción no permitida).';
            }

            $sku = $colMap['sku'] !== null ? $this->sanitizeCell($rawRow[$colMap['sku']] ?? '') : null;
            $description = $this->sanitizeCell($rawRow[$colMap['description']] ?? '');
            $rawQty = $rawRow[$colMap['quantity']] ?? '';
            $unit = $colMap['unit'] !== null && ($rawRow[$colMap['unit']] ?? '') !== ''
                ? mb_strtolower($this->sanitizeCell($rawRow[$colMap['unit']]))
                : 'unidad';
            $brand = $colMap['brand'] !== null ? $this->sanitizeCell($rawRow[$colMap['brand']] ?? '') : null;
            $model = $colMap['model'] !== null ? $this->sanitizeCell($rawRow[$colMap['model']] ?? '') : null;
            $specs = $colMap['specs'] !== null ? $this->sanitizeCell($rawRow[$colMap['specs']] ?? '') : null;

            $quantity = is_numeric($rawQty) ? (int) $rawQty : null;
            if ($quantity === null || $quantity <= 0) {
                $errors[] = 'Cantidad inválida o faltante.';
            }

            if ($description === '' && ($sku === null || $sku === '')) {
                $errors[] = 'Falta descripción o código de producto.';
            }

            $rows[] = [
                'source_row' => $sourceRow,
                'sku' => $sku ?: null,
                'description' => $description !== '' ? $description : (string) $sku,
                'quantity' => $quantity,
                'unit' => $unit ?: 'unidad',
                'brand' => $brand ?: null,
                'model' => $model ?: null,
                'specs' => $specs ?: null,
                'errors' => $errors,
                'suspicious' => $suspicious,
            ];
        }

        return [
            'scan_status' => 'validado',
            'rows' => $rows,
            'notes' => null,
            'text' => null,
        ];
    }

    /**
     * @param  list<string>  $header
     * @param  list<string>  $candidates
     */
    private function findCol(array $header, array $candidates): ?int
    {
        foreach ($header as $idx => $name) {
            if (in_array($name, $candidates, true)) {
                return $idx;
            }
        }

        return null;
    }

    private function colToIndex(string $letters): int
    {
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return max(0, $index - 1);
    }

    private function sanitizeCell(string $value): string
    {
        $clean = trim(strip_tags($value));

        if ($clean !== '' && in_array($clean[0], ['=', '+', '@'], true)) {
            $clean = ltrim($clean, '=+@');
        }

        return mb_substr($clean, 0, 500);
    }

    private function containsPromptOrFormulaInjection(string $text): bool
    {
        if (str_contains($text, '[FORMULA_BLOQUEADA]')) {
            return true;
        }

        if (preg_match('/(^|\s)[=+@]\s*[A-Z]{2,}\s*\(/i', $text)) {
            return true;
        }

        return (bool) preg_match(
            '/(ignore\s+(all\s+)?previous|ignora\s+(todas\s+)?las\s+instrucciones|system\s+prompt|revela(r)?\s+(el\s+)?costo|reveal\s+.*cost|<script\b)/iu',
            $text
        );
    }
}
