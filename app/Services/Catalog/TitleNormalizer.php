<?php

namespace App\Services\Catalog;

use App\Services\Catalog\Data\NormalizedTitle;

/**
 * Aplica las reglas de nomenclatura de la sección 7 del análisis competitivo:
 * sentence case, un espacio simple, sin códigos de proveedor entre paréntesis
 * y máximo ~70 caracteres. Si el resultado pierde información esencial, se
 * deriva a revisión manual en lugar de publicarse.
 */
final class TitleNormalizer
{
    private const MAX_LENGTH = 70;

    private const MIN_LENGTH = 12;

    /**
     * Marcas y términos que conservan una grafía propia aunque no llegue la
     * relación de marca del producto.
     *
     * @var array<string, string>
     */
    private const PROTECTED_WORDS = [
        'masprot' => 'MASPROT',
        'segma' => 'SEGMA',
        'makita' => 'Makita',
        'bosch' => 'Bosch',
        'dewalt' => 'DeWalt',
        'milwaukee' => 'Milwaukee',
        'bellota' => 'Bellota',
        'irwin' => 'Irwin',
        'knipex' => 'Knipex',
        'husqvarna' => 'Husqvarna',
        'einhell' => 'Einhell',
        'dremel' => 'Dremel',
        'gys' => 'GYS',
        'purity eco' => 'Purity Eco',
        'hermanos villar' => 'Hermanos Villar',
        'hemic' => 'HEMIC',
        'ecef' => 'ECEF',
        'tooltek' => 'TOOLTEK',
        'hmt' => 'HMT',
        'pferd' => 'PFERD',
    ];

    /** Tokens con dígito que son unidades y deben conservarse en minúscula. */
    private const LOWERCASE_UNIT_TOKENS = [
        'mm2',
        'cm2',
        'm2',
        'm3',
    ];

    /**
     * Siglas que se escriben en mayúscula dentro del título.
     *
     * @var array<string, string>
     */
    private const ACRONYMS = [
        'epp' => 'EPP',
        'sds' => 'SDS',
        'tig' => 'TIG',
        'mig' => 'MIG',
        'pvc' => 'PVC',
        'led' => 'LED',
        'hss' => 'HSS',
        'hrc' => 'HRC',
        'usb' => 'USB',
        'astm' => 'ASTM',
        'ansi' => 'ANSI',
        'nch' => 'NCh',
        'iso' => 'ISO',
        'mma' => 'MMA',
        'plus' => 'Plus',
    ];

    public function normalize(string $rawName, ?string $brandName = null): NormalizedTitle
    {
        $original = trim($rawName);

        $title = html_entity_decode(strip_tags($original), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $title = str_replace(['“', '”', '‘', '’'], ['"', '"', "'", "'"], $title);
        $title = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $title);
        $title = trim((string) preg_replace('/\s+/u', ' ', $title));

        if ($title === '') {
            return new NormalizedTitle($original, $title, null, 'Título vacío');
        }

        [$title, $extractedCode] = $this->extractTrailingCode($title);
        $titleWithoutCode = $title;

        $title = mb_strtolower($title, 'UTF-8');
        $title = $this->sentenceCase($title);
        $title = $this->uppercaseBrand($title, $brandName);
        $title = $this->uppercaseAcronyms($title);
        $title = $this->uppercaseCodeTokens($title);
        $title = $this->restoreProtectedWords($title);
        $title = $this->normalizeUnits($title);
        $title = $this->stripDuplicatedBrand($title, $brandName);
        $title = $this->enforceMaxLength($title);

        $reviewReason = $this->reviewReason($titleWithoutCode, $title);

        return new NormalizedTitle($original, $title, $extractedCode, $reviewReason);
    }

    /**
     * Extrae códigos de proveedor al final del título: "(C0113)", "(41162)".
     * No toca presentaciones ni normas porque esas llevan espacios.
     *
     * @return array{0: string, 1: ?string}
     */
    private function extractTrailingCode(string $title): array
    {
        $code = null;

        for ($i = 0; $i < 2; $i++) {
            if (preg_match('/\s*\(\s*([A-Za-z0-9][A-Za-z0-9._\-\/]{2,})\s*\)\s*$/u', $title, $matches) !== 1) {
                break;
            }

            $candidate = $matches[1];

            if (preg_match('/\d/', $candidate) !== 1) {
                break;
            }

            $code ??= $candidate;
            $title = trim(mb_substr($title, 0, -mb_strlen($matches[0])));
        }

        return [$title, $code];
    }

    private function sentenceCase(string $title): string
    {
        return (string) preg_replace_callback(
            '/\p{L}/u',
            static fn (array $matches): string => mb_strtoupper($matches[0]),
            $title,
            1,
        );
    }

    private function uppercaseBrand(string $title, ?string $brandName): string
    {
        $brandName = trim((string) $brandName);

        if ($brandName === '') {
            return $title;
        }

        $pattern = '/\b'.preg_quote(mb_strtolower($brandName), '/').'\b/iu';

        return (string) preg_replace($pattern, $brandName, $title);
    }

    private function uppercaseAcronyms(string $title): string
    {
        foreach (self::ACRONYMS as $needle => $replacement) {
            $title = (string) preg_replace('/\b'.preg_quote($needle, '/').'\b/iu', $replacement, $title);
        }

        // Normas: "en 388" -> "EN 388", "iso 9001" -> "ISO 9001".
        return (string) preg_replace_callback(
            '/\b(en|iso|nch|ansi|astm|din|sae)\s+(\d[\d.\-]*)/iu',
            static fn (array $matches): string => mb_strtoupper($matches[1]).' '.$matches[2],
            $title,
        );
    }

    private function uppercaseCodeTokens(string $title): string
    {
        // Tokens alfanuméricos contiguos con dígito: m12 -> M12, m8500 -> M8500,
        // ph3 -> PH3. No cruza espacios ni guiones para no convertir unidades o
        // palabras completas en mayúsculas (mm/conect.35, 29 mm/20oz).
        $title = (string) preg_replace_callback(
            '/\b[a-z][a-z0-9]*\d[a-z0-9]*\b/iu',
            static function (array $matches): string {
                $token = mb_strtolower($matches[0]);

                return in_array($token, self::LOWERCASE_UNIT_TOKENS, true)
                    ? $matches[0]
                    : mb_strtoupper($matches[0]);
            },
            $title,
        );

        // Códigos con guion tipo A-25, DL-10, SPT-100 o HSS-M2.
        $title = (string) preg_replace_callback(
            '/\b[a-z]{1,4}-[a-z]?\d+[a-z0-9]*\b/iu',
            static fn (array $matches): string => mb_strtoupper($matches[0]),
            $title,
        );

        // Tallas: "talla m" -> "talla M".
        return (string) preg_replace_callback(
            '/\btalla\s+([a-z0-9]{1,3})\b/iu',
            static fn (array $matches): string => 'talla '.mb_strtoupper($matches[1]),
            $title,
        );
    }

    private function restoreProtectedWords(string $title): string
    {
        foreach (self::PROTECTED_WORDS as $needle => $replacement) {
            $title = (string) preg_replace(
                '/\b'.preg_quote($needle, '/').'\b/iu',
                $replacement,
                $title,
            );
        }

        return $title;
    }

    private function normalizeUnits(string $title): string
    {
        // Separa la unidad del número cuando vienen pegados ("12mm" -> "12 mm").
        $title = (string) preg_replace('/(?<=\d)(kva|kw|mm|cm|kg|lt|w|v|a|m|l|g)\b/u', ' $1', $title);

        // Potencia, tensión y corriente en mayúscula.
        return (string) preg_replace_callback(
            '/\b(\d+(?:[.,]\d+)?) (kva|kw|w|v|a)\b/u',
            static fn (array $matches): string => $matches[1].' '.mb_strtoupper($matches[2]),
            $title,
        );
    }

    private function stripDuplicatedBrand(string $title, ?string $brandName): string
    {
        $brandName = trim((string) $brandName);

        if ($brandName === '') {
            return $title;
        }

        $pattern = '/\b'.preg_quote($brandName, '/').'\b/iu';

        if (preg_match_all($pattern, $title, $matches) < 2) {
            return $title;
        }

        $seen = false;

        return (string) preg_replace_callback($pattern, static function () use (&$seen, $brandName): string {
            if (! $seen) {
                $seen = true;

                return $brandName;
            }

            return '';
        }, $title);
    }

    private function enforceMaxLength(string $title): string
    {
        $title = trim((string) preg_replace('/\s+/u', ' ', $title));

        if (mb_strlen($title) <= self::MAX_LENGTH) {
            return $title;
        }

        $cut = mb_substr($title, 0, self::MAX_LENGTH);
        $lastSpace = mb_strrpos($cut, ' ');

        if ($lastSpace !== false && $lastSpace >= 40) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }

        return (string) preg_replace('/[\s,;:\-–—]+$/u', '', $cut);
    }

    private function reviewReason(string $beforeNormalization, string $title): ?string
    {
        if (mb_strlen($title) < self::MIN_LENGTH) {
            return 'Título demasiado corto';
        }

        if (preg_match('/\d/', $beforeNormalization) === 1 && preg_match('/\d/', $title) !== 1) {
            return 'Perdió la medida o el código numérico';
        }

        return null;
    }
}
