<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Genera slugs planos de 2 a 4 palabras para subcategorías y familias V4.3.
 *
 * Ej: "Siliconas y selladores" -> "siliconas-selladores";
 * "Instrumentos de medición y metrología" -> "instrumentos-medicion-metrologia".
 */
final class CategorySlugShortener
{
    private const MAX_WORDS = 4;

    /** @var list<string> */
    private const STOPWORDS = [
        'de', 'del', 'la', 'el', 'los', 'las', 'para', 'y', 'e', 'en',
        'con', 'sin', 'por', 'un', 'una', 'unos', 'unas', 'al', 'a', 'o',
    ];

    public static function slugFor(string $name): string
    {
        $tokens = array_values(array_filter(
            explode('-', Str::slug($name)),
            static fn (string $token): bool => $token !== '' && ! in_array($token, self::STOPWORDS, true),
        ));

        $selected = array_slice($tokens !== [] ? $tokens : explode('-', Str::slug($name)), 0, self::MAX_WORDS);

        return $selected !== [] ? implode('-', $selected) : 'categoria';
    }
}
