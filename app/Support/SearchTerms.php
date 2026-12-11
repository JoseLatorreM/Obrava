<?php

namespace App\Support;

final class SearchTerms
{
    /**
     * Variantes de una palabra para búsquedas por LIKE.
     *
     * Se mantiene por compatibilidad; la lógica vive en SearchText.
     *
     * @return list<string>
     */
    public static function variants(string $keyword): array
    {
        return SearchText::variants($keyword);
    }
}
