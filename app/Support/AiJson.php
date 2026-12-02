<?php

namespace App\Support;

final class AiJson
{
    /**
     * Extrae el primer objeto JSON de una respuesta de texto del modelo.
     *
     * @return array<string, mixed>|null
     */
    public static function decodeObject(?string $content): ?array
    {
        if ($content === null) {
            return null;
        }

        $clean = trim($content);
        $clean = (string) preg_replace('/^```(?:json)?\s*/i', '', $clean);
        $clean = (string) preg_replace('/\s*```$/', '', $clean);

        $start = strpos($clean, '{');
        $end = strrpos($clean, '}');

        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        $decoded = json_decode(substr($clean, $start, $end - $start + 1), true);

        return is_array($decoded) ? $decoded : null;
    }
}
