<?php

namespace App\Support;

/**
 * Copy editorial de las marcas con página pública. El contenido vive en
 * `resources/data/marcas.php`; las marcas sin entrada usan un texto genérico.
 */
final class BrandCopy
{
    private const ALIASES = [
        'blackdecker' => 'black-decker',
        'black-decker' => 'black-decker',
        'purity' => 'purity-eco',
        'purityeco' => 'purity-eco',
    ];

    /**
     * @var array<string, array{tagline: string, intro: list<string>, highlights: list<string>, seo_description: string}>|null
     */
    private static ?array $brands = null;

    /**
     * @return array{tagline: string, intro: list<string>, highlights: list<string>, seo_description: string}|null
     */
    public static function for(string $slug): ?array
    {
        $key = self::ALIASES[$slug] ?? $slug;

        return self::all()[$key] ?? null;
    }

    /**
     * @return array{tagline: string, intro: list<string>, highlights: list<string>, seo_description: string}
     */
    public static function fallback(string $brandName): array
    {
        return [
            'tagline' => 'Productos para empresas',
            'intro' => [
                $brandName.' forma parte del catálogo de OBRAVA.CL. Los productos disponibles se cotizan según stock, condiciones y despacho de tu empresa.',
                'Si necesitas una referencia que no aparece, envía tu requerimiento y lo buscamos con nuestros proveedores.',
            ],
            'highlights' => [
                'Cotización formal para empresas.',
                'Disponibilidad sujeta a revalidación.',
                'Despacho coordinado según zona.',
            ],
            'seo_description' => 'Productos '.$brandName.' disponibles en OBRAVA.CL. Cotiza para tu empresa con facturación y despacho.',
        ];
    }

    /**
     * @return array<string, array{tagline: string, intro: list<string>, highlights: list<string>, seo_description: string}>
     */
    private static function all(): array
    {
        if (self::$brands === null) {
            $path = resource_path('data/marcas.php');
            $brands = is_file($path) ? require $path : [];
            self::$brands = is_array($brands) ? $brands : [];
        }

        return self::$brands;
    }
}
