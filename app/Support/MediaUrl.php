<?php

namespace App\Support;

/**
 * Reglas de medios propios: la web pública solo sirve imágenes desde el
 * dominio de la aplicación o su CDN (Cloudinary), nunca hotlinks de proveedores.
 */
final class MediaUrl
{
    /** @var list<string> */
    private const OWN_HOSTS = ['res.cloudinary.com'];

    public static function isHttp(string $value): bool
    {
        return preg_match('#^https?://#i', trim($value)) === 1;
    }

    public static function isOwn(string $url): bool
    {
        $host = parse_url(trim($url), PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return false;
        }

        $host = mb_strtolower($host);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $allowed = array_filter([
            is_string($appHost) ? mb_strtolower($appHost) : null,
            ...self::OWN_HOSTS,
        ]);

        foreach ($allowed as $allowedHost) {
            if ($host === $allowedHost || str_ends_with($host, '.'.$allowedHost)) {
                return true;
            }
        }

        return false;
    }
}
