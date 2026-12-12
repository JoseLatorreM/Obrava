<?php

namespace App\Support;

/**
 * Evita respuestas fuera de español (incluidos glitches con caracteres CJK)
 * y entrega un fallback seguro en español.
 */
final class BravoLanguageGuard
{
    private const FOREIGN_SCRIPT = '/[\x{4E00}-\x{9FFF}\x{3040}-\x{30FF}\x{AC00}-\x{D7AF}\x{0400}-\x{04FF}]/u';

    public static function isSafe(string $text): bool
    {
        $text = trim($text);

        if ($text === '') {
            return false;
        }

        if (preg_match(self::FOREIGN_SCRIPT, $text) === 1) {
            return false;
        }

        $spanish = preg_match_all('/\b(el|la|los|las|de|que|para|con|una|un|por|del|al|es|son|como|tu|su|más|sin|no|sí|puedes|tienes|necesitas)\b/iu', $text) ?: 0;
        $english = preg_match_all('/\b(the|and|with|your|you|we|our|this|that|for|are|can|have|need|please|hello|from|will|would|safety)\b/i', $text) ?: 0;

        return ! ($english >= 3 && $english > $spanish);
    }

    public static function safe(string $text, string $fallback): string
    {
        return self::isSafe($text) ? trim($text) : $fallback;
    }
}
