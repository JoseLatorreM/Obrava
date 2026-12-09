<?php

namespace App\Services\Export;

use RuntimeException;
use ZipArchive;

/**
 * Escritor XLSX mínimo, sin dependencias externas.
 *
 * Genera hojas con encabezado, texto, números, moneda y porcentaje. No intenta
 * cubrir todo el formato Excel: es suficiente para reportes internos.
 */
final class SimpleXlsxWriter
{
    /**
     * @param  array<string, array{
     *     headers: list<string>,
     *     rows: iterable<int, array<int, mixed>>,
     *     widths?: list<int>,
     *     money_columns?: list<int>,
     *     percent_columns?: list<int>
     * }>  $sheets
     */
    public function write(string $path, array $sheets, string $title = 'OBRAVA.CL'): void
    {
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException("No se pudo crear el directorio {$directory}.");
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("No se pudo crear el archivo {$path}.");
        }

        try {
            $names = array_keys($sheets);

            $zip->addFromString('[Content_Types].xml', $this->contentTypes($names));
            $zip->addFromString('_rels/.rels', $this->rootRelations());
            $zip->addFromString('docProps/core.xml', $this->coreProperties($title));
            $zip->addFromString('docProps/app.xml', $this->appProperties());
            $zip->addFromString('xl/workbook.xml', $this->workbook($names));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelations($names));
            $zip->addFromString('xl/styles.xml', $this->styles());

            foreach (array_values($sheets) as $index => $sheet) {
                $zip->addFromString(
                    'xl/worksheets/sheet'.($index + 1).'.xml',
                    $this->worksheet($sheet)
                );
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  array<string, mixed>  $sheet
     */
    private function worksheet(array $sheet): string
    {
        $headers = array_values($sheet['headers'] ?? []);
        $widths = array_values($sheet['widths'] ?? []);
        $money = array_flip($sheet['money_columns'] ?? []);
        $percent = array_flip($sheet['percent_columns'] ?? []);

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        if ($widths !== []) {
            $xml .= '<cols>';

            foreach ($widths as $index => $width) {
                $column = $index + 1;
                $xml .= '<col min="'.$column.'" max="'.$column.'" width="'.(float) $width.'" customWidth="1"/>';
            }

            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';

        if ($headers !== []) {
            $xml .= '<row r="1">';

            foreach ($headers as $index => $header) {
                $xml .= $this->cell($this->column($index + 1).'1', $header, 1);
            }

            $xml .= '</row>';
        }

        $rowNumber = 2;

        foreach ($sheet['rows'] ?? [] as $row) {
            $xml .= '<row r="'.$rowNumber.'">';

            foreach (array_values($row) as $index => $value) {
                $column = $index + 1;
                $reference = $this->column($column).$rowNumber;
                $style = 0;

                if (isset($money[$column])) {
                    $style = 2;
                } elseif (isset($percent[$column])) {
                    $style = 3;
                }

                $xml .= $this->cell($reference, $value, $style);
            }

            $xml .= '</row>';
            $rowNumber++;
        }

        $xml .= '</sheetData></worksheet>';

        return $xml;
    }

    private function cell(string $reference, mixed $value, int $style): string
    {
        if ($value === null || $value === '') {
            return '<c r="'.$reference.'" s="'.$style.'"/>';
        }

        if (is_int($value) || is_float($value)) {
            return '<c r="'.$reference.'" s="'.$style.'"><v>'.$value.'</v></c>';
        }

        if (is_bool($value)) {
            return '<c r="'.$reference.'" s="'.$style.'" t="b"><v>'.($value ? 1 : 0).'</v></c>';
        }

        $text = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<c r="'.$reference.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
    }

    private function column(int $index): string
    {
        $letters = '';

        while ($index > 0) {
            $index--;
            $letters = chr(65 + ($index % 26)).$letters;
            $index = intdiv($index, 26);
        }

        return $letters;
    }

    /**
     * @param  list<string>  $names
     */
    private function contentTypes(array $names): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $xml .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $xml .= '<Default Extension="xml" ContentType="application/xml"/>';
        $xml .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $xml .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

        foreach (array_keys($names) as $index) {
            $xml .= '<Override PartName="/xl/worksheets/sheet'.($index + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        $xml .= '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>';
        $xml .= '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>';
        $xml .= '</Types>';

        return $xml;
    }

    private function rootRelations(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  list<string>  $names
     */
    private function workbook(array $names): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';

        foreach (array_keys($names) as $index) {
            $name = htmlspecialchars((string) $names[$index], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= '<sheet name="'.$name.'" sheetId="'.($index + 1).'" r:id="rId'.($index + 1).'"/>';
        }

        $xml .= '</sheets></workbook>';

        return $xml;
    }

    /**
     * @param  list<string>  $names
     */
    private function workbookRelations(array $names): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';

        foreach (array_keys($names) as $index) {
            $xml .= '<Relationship Id="rId'.($index + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.($index + 1).'.xml"/>';
        }

        $xml .= '<Relationship Id="rId'.(count($names) + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $xml .= '</Relationships>';

        return $xml;
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="#,##0"/><numFmt numFmtId="165" formatCode="0.00%"/></numFmts>'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF0B1F3B"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private function coreProperties(string $title): string
    {
        $now = now()->toIso8601ZuluString();
        $title = htmlspecialchars($title, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:title>'.$title.'</dc:title><dc:creator>OBRAVA.CL</dc:creator><cp:lastModifiedBy>OBRAVA.CL</cp:lastModifiedBy>'
            .'<dcterms:created xsi:type="dcterms:W3CDTF">'.$now.'</dcterms:created>'
            .'<dcterms:modified xsi:type="dcterms:W3CDTF">'.$now.'</dcterms:modified>'
            .'</cp:coreProperties>';
    }

    private function appProperties(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            .'<Application>OBRAVA.CL</Application></Properties>';
    }
}
