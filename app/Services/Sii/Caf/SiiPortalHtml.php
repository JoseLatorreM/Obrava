<?php

namespace App\Services\Sii\Caf;

/**
 * Utilidades para leer los formularios HTML del portal de facturación del SII.
 *
 * El portal mezcla formularios con atributos entre comillas, sin comillas y
 * valores vacíos; por eso se toleran las tres formas.
 */
final class SiiPortalHtml
{
    public static function formAction(string $html): ?string
    {
        if (preg_match('/<form[^>]*action\s*=\s*"([^"]+)"/i', $html, $matches) === 1) {
            return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (preg_match("/<form[^>]*action\s*=\s*'([^']+)'/i", $html, $matches) === 1) {
            return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public static function inputValues(string $html): array
    {
        preg_match_all('/<input[^>]+>/i', $html, $matches);

        $values = [];

        foreach ($matches[0] as $tag) {
            $name = self::attribute($tag, 'name');

            if ($name === null || $name === '') {
                continue;
            }

            $values[$name] = self::attribute($tag, 'value') ?? '';
        }

        return $values;
    }

    public static function visibleText(string $html, int $max = 4000): string
    {
        $text = preg_replace('/<script[\s\S]*?<\/script>/i', ' ', $html) ?? '';
        $text = preg_replace('/<style[\s\S]*?<\/style>/i', ' ', $text) ?? '';
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\xC2\xA0", "\xA0"], ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text) ?? '';

        return mb_substr(trim($text), 0, $max);
    }

    private static function attribute(string $tag, string $name): ?string
    {
        $attribute = preg_quote($name, '/');

        if (preg_match('/'.$attribute.'\s*=\s*"([^"]*)"/i', $tag, $matches) === 1) {
            return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (preg_match("/{$attribute}\\s*=\\s*'([^']*)'/i", $tag, $matches) === 1) {
            return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (preg_match('/(?:^|[\s<])'.$attribute.'\s*=\s*([^\s>"\']+)/i', $tag, $matches) === 1) {
            return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return null;
    }
}
