<?php

namespace App\Services\Rfq;

use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * Extrae texto de un PDF usando poppler-utils (pdftotext).
 * Si el binario no existe o falla, devuelve null y el RFQ se deriva a revisión.
 */
final class PdfTextExtractor
{
    public function extract(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }

        $binary = (string) config('obrava.attachments.pdf_text_binary', 'pdftotext');

        try {
            $result = Process::timeout(20)->run([
                $binary,
                '-layout',
                '-enc',
                'UTF-8',
                $path,
                '-',
            ]);

            if (! $result->successful()) {
                return null;
            }

            $text = trim($result->output());

            return $text !== '' ? mb_substr($text, 0, 30000) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
