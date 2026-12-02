<?php

namespace App\Support;

final class SearchTerms
{
    /**
     * Variantes simples para español: plural, singular y singular de "-es".
     *
     * @return list<string>
     */
    public static function variants(string $keyword): array
    {
        $keyword = mb_strtolower(trim($keyword));

        if ($keyword === '') {
            return [];
        }

        $variants = [$keyword];

        if (str_ends_with($keyword, 'es') && mb_strlen($keyword) > 4) {
            $variants[] = mb_substr($keyword, 0, -2);
        }

        if (str_ends_with($keyword, 's') && mb_strlen($keyword) > 3) {
            $variants[] = mb_substr($keyword, 0, -1);
        }

        return array_values(array_unique(array_filter($variants)));
    }
}
