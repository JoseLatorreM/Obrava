<?php

namespace App\Services\Ai\Chat;

use App\Support\SearchText;

/**
 * Divide una solicitud en unidades de búsqueda.
 *
 * Un mensaje como “20 cascos, 10 guantes y 5 taladros” no debe buscar la
 * frase completa: cada producto se resuelve por separado y luego se fusiona.
 */
final class BravoRequestSegments
{
    /**
     * @return list<string>
     */
    public static function from(string $message, int $limit = 12): array
    {
        $message = trim($message);

        if ($message === '') {
            return [];
        }

        $parts = preg_split('/\r\n|\n|;|,|\s+y\s+|\s+e\s+|\s+and\s+|\s*\+\s*/iu', $message) ?: [];
        $segments = [];

        foreach ($parts as $part) {
            $part = trim($part);

            if ($part === '' || SearchText::tokenGroups($part) === []) {
                continue;
            }

            $segments[$part] = true;

            if (count($segments) >= max(1, $limit)) {
                break;
            }
        }

        if ($segments === []) {
            return [$message];
        }

        return array_keys($segments);
    }
}
