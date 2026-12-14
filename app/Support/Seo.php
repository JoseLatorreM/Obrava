<?php

namespace App\Support;

/**
 * Utilidades centrales de SEO para la web pública.
 *
 * Mantiene una sola política de títulos, descripciones, canónicas y robots.
 */
final class Seo
{
    private const TRANSACTIONAL_ROUTES = [
        'carrito.*',
        'checkout.*',
        'cotizacion.*',
        'cotizacion.publica.*',
        'bravo.send',
        'payments.*',
        'cuenta.*',
        'empresa.invitacion.*',
        'rfq.recibida',
        'password.*',
        'verification.*',
        'login',
        'register',
    ];

    private const FILTER_PARAMETERS = ['q', 'marca', 'orden', 'disponible', 'categoria', 'por', 'vista', 'page'];

    public static function title(?string $title, ?string $fallback = null): string
    {
        $value = self::clean($title);

        if ($value === '') {
            $value = self::clean($fallback) ?: (string) config('seo.home_title');
        }

        return self::truncate($value, (int) config('seo.title_max_length', 62));
    }

    public static function description(?string $value, ?string $fallback = null): string
    {
        $text = self::clean($value);

        if ($text === '') {
            $text = self::clean($fallback) ?: (string) config('seo.default_description');
        }

        return self::truncate($text, (int) config('seo.description_max_length', 158));
    }

    public static function image(?string $image = null): string
    {
        $image = trim((string) $image);

        if ($image === '') {
            $image = (string) config('seo.default_image');
        }

        if (preg_match('/^https?:\/\//i', $image) === 1) {
            return $image;
        }

        return url($image);
    }

    public static function canonical(?string $override = null): string
    {
        if ($override !== null && $override !== '') {
            return $override;
        }

        $canonical = url()->current();
        $page = request()->query('page');

        if (is_scalar($page) && (int) $page > 1) {
            $canonical .= '?page='.(int) $page;
        }

        return $canonical;
    }

    public static function robots(?string $override = null): string
    {
        if ($override !== null && $override !== '') {
            return $override;
        }

        if (config('obrava.preview.noindex', true)) {
            return 'noindex, nofollow, noarchive';
        }

        if (request()->routeIs(self::TRANSACTIONAL_ROUTES)) {
            return 'noindex, nofollow';
        }

        // Los filtros y búsquedas internas no aportan páginas únicas: se rastrean, no se indexan.
        if (request()->routeIs('catalogo', 'categoria.show', 'marca.show') && self::hasFilters()) {
            return 'noindex, follow';
        }

        return 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
    }

    public static function hasFilters(): bool
    {
        foreach (self::FILTER_PARAMETERS as $parameter) {
            if ($parameter !== 'page' && request()->filled($parameter)) {
                return true;
            }
        }

        return false;
    }

    private static function clean(?string $value): string
    {
        $text = trim((string) $value);
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private static function truncate(string $value, int $max): string
    {
        if ($max <= 0 || mb_strlen($value) <= $max) {
            return $value;
        }

        $cut = mb_substr($value, 0, $max - 1);
        $lastSpace = mb_strrpos($cut, ' ');

        if ($lastSpace !== false && $lastSpace > (int) ($max * 0.6)) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }

        return rtrim($cut, " .,;:").'…';
    }
}
