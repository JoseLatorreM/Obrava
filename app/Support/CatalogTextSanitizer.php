<?php

namespace App\Support;

/**
 * Sanea texto de catálogo: corrige mojibake, decodifica entidades HTML y
 * elimina CSS/etiquetas crudas que llegan en fichas de proveedor.
 *
 * El HTML de una descripción no se renderiza: se conserva solo el texto
 * legible. Una descripción vacía o sin contenido útil pasa a null.
 */
final class CatalogTextSanitizer
{
    private const MOJIBAKE_MAP = [
        'â€™' => '’',
        'â€˜' => '‘',
        'â€œ' => '“',
        'â€' => '”',
        'â€“' => '–',
        'â€”' => '—',
        'â€¦' => '…',
        'â€¢' => '•',
        'â„¢' => '™',
        'â‚¬' => '€',
        'Ã¡' => 'á',
        'Ã©' => 'é',
        'Ã³' => 'ó',
        'Ãº' => 'ú',
        'Ã±' => 'ñ',
        'Ã¼' => 'ü',
        'Ã‰' => 'É',
        'Ã“' => 'Ó',
        'Ãš' => 'Ú',
        'Ã‘' => 'Ñ',
        'Ãœ' => 'Ü',
        'Âº' => 'º',
        'Âª' => 'ª',
        'Â°' => '°',
        'Â¿' => '¿',
        'Â¡' => '¡',
        'Â ' => ' ',
        'âº' => 'º',
        'âª' => 'ª',
    ];

    /**
     * Limpia una descripción o texto largo de catálogo.
     */
    public static function clean(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        $text = self::fixMojibake($text);
        $text = self::decodeEntities($text);
        $text = (string) preg_replace('/<(script|style|noscript|svg)\b[^>]*>.*?<\/\1>/is', ' ', $text);
        $text = (string) preg_replace('/<!--.*?-->/s', ' ', $text);
        $text = (string) preg_replace('/<\s*br\s*\/?>/i', "\n", $text);
        $text = (string) preg_replace('/<\/(?:p|div|li|tr|h[1-6]|section|article|table|ul|ol)>/i', "\n", $text);
        $text = self::stripCss($text);
        $text = strip_tags($text);
        $text = self::decodeEntities($text);
        $text = str_replace(["\u{00A0}", "\u{200B}", "\u{FEFF}"], [' ', '', ''], $text);
        $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);
        $text = (string) preg_replace('/[ \t]+/u', ' ', $text);
        $text = (string) preg_replace('/ *\n */u', "\n", $text);
        $text = (string) preg_replace('/\n{3,}/u', "\n\n", $text);
        $text = trim($text);

        return $text === '' || mb_strlen($text) < 2 ? null : $text;
    }

    /**
     * Limpia un nombre corto (sin tocar medidas ni signos de unidad).
     */
    public static function cleanName(?string $text): string
    {
        if ($text === null) {
            return '';
        }

        $text = self::fixMojibake($text);
        $text = self::decodeEntities($text);
        $text = strip_tags($text);
        $text = str_replace("\u{00A0}", ' ', $text);
        $text = (string) preg_replace('/[\x00-\x1F\x7F]/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Devuelve una descripción corta (máx. 500 por defecto) en una sola línea.
     */
    public static function short(?string $text, int $max = 500): ?string
    {
        $clean = self::clean($text);

        if ($clean === null) {
            return null;
        }

        $flat = trim((string) preg_replace('/\s+/u', ' ', $clean));
        $max = max(20, $max);

        if (mb_strlen($flat) <= $max) {
            return $flat;
        }

        $cut = mb_substr($flat, 0, $max - 3);
        $space = mb_strrpos($cut, ' ');

        if ($space !== false && $space > (int) ($max * 0.6)) {
            $cut = mb_substr($cut, 0, $space);
        }

        return rtrim($cut, " .,;:").'...';
    }

    private static function fixMojibake(string $text): string
    {
        $text = strtr($text, self::MOJIBAKE_MAP);

        for ($pass = 0; $pass < 2; $pass++) {
            if (preg_match('/Ã.|Â.|â€|â[ºª]/u', $text) !== 1) {
                break;
            }

            $converted = @mb_convert_encoding($text, 'Windows-1252', 'UTF-8');

            if (! is_string($converted)
                || $converted === ''
                || ! mb_check_encoding($converted, 'UTF-8')
                || str_contains($converted, '?')) {
                break;
            }

            $text = $converted;
        }

        return $text;
    }

    private static function decodeEntities(string $text): string
    {
        for ($pass = 0; $pass < 3; $pass++) {
            $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if ($decoded === $text) {
                break;
            }

            $text = $decoded;
        }

        return $text;
    }

    private static function stripCss(string $text): string
    {
        if (! str_contains($text, '{') && preg_match('/^\s*[.#]?[\w-]+\s*:\s*[^;\n]+;/m', $text) !== 1) {
            return $text;
        }

        for ($pass = 0; $pass < 4; $pass++) {
            $before = $text;
            // @media puede contener un bloque interno.
            $text = (string) preg_replace('/@media[^{}]*\{(?:[^{}]|\{[^{}]*\})*\}/s', ' ', $text);
            $text = (string) preg_replace('/[^{}\n]*\{[^{}]*\}/s', ' ', $text);

            if ($text === $before) {
                break;
            }
        }

        // Declaraciones CSS sueltas que quedaron sin llaves.
        $text = (string) preg_replace('/^\s*[a-z-]+\s*:\s*[^;\n]{1,120};.*$/mi', '', $text);

        return $text;
    }
}
