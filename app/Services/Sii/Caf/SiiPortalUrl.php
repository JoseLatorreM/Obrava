<?php

namespace App\Services\Sii\Caf;

/**
 * Resuelve URLs relativas del portal SII contra la URL base de la petición.
 */
final class SiiPortalUrl
{
    public static function resolve(string $location, string $baseUrl, string $defaultHost): string
    {
        if (preg_match('#^https?://#i', $location) === 1) {
            return $location;
        }

        $parts = parse_url($baseUrl);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? $defaultHost;

        if (str_starts_with($location, '//')) {
            return $scheme.':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return "{$scheme}://{$host}{$location}";
        }

        if (str_starts_with($location, '?')) {
            $path = $parts['path'] ?? '/';

            return "{$scheme}://{$host}{$path}{$location}";
        }

        $path = $parts['path'] ?? '/';
        $position = strrpos($path, '/');
        $directory = $position === false ? '/' : substr($path, 0, $position + 1);

        return "{$scheme}://{$host}{$directory}{$location}";
    }
}
