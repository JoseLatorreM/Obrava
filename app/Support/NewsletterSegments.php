<?php

namespace App\Support;

/**
 * Segmentos de la newsletter pública.
 *
 * Se derivan de la taxonomía del catálogo (máximo 8 raíces) más una opción
 * transversal. Cada segmento alimenta una lista de correo independiente para
 * que el envío mensual sea relevante sin exponer datos comerciales.
 */
final class NewsletterSegments
{
    public const GENERAL = 'general';

    /**
     * @return array<string, array{label: string, description: string}>
     */
    public static function all(): array
    {
        $segments = [
            self::GENERAL => [
                'label' => 'Todas las áreas',
                'description' => 'Una selección transversal de lo que más se cotiza en obra.',
            ],
        ];

        foreach (Taxonomy::roots() as $root) {
            $segments[$root['slug']] = [
                'label' => $root['name'],
                'description' => self::descriptions()[$root['slug']]
                    ?? 'Novedades y criterios de compra de '.mb_strtolower($root['name']).'.',
            ];
        }

        return $segments;
    }

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_keys(self::all());
    }

    public static function isValid(string $segment): bool
    {
        return array_key_exists($segment, self::all());
    }

    public static function label(string $segment): string
    {
        return self::all()[$segment]['label'] ?? self::all()[self::GENERAL]['label'];
    }

    public static function description(string $segment): string
    {
        return self::all()[$segment]['description'] ?? self::all()[self::GENERAL]['description'];
    }

    public static function listName(string $segment): string
    {
        return 'Newsletter · '.self::label($segment);
    }

    /**
     * @return array<string, string>
     */
    private static function descriptions(): array
    {
        return [
            'seguridad-y-epp' => 'Nuevos EPP, certificaciones, tallas y cómo armar un kit por oficio.',
            'pernos-y-fijaciones' => 'Especificaciones, normas y alternativas de fijación estructural.',
            'herramientas' => 'Lanzamientos, comparativas y mantención de herramientas.',
            'consumibles' => 'Discos, soldadura, lubricantes y químicos: rendimiento y reposición.',
            'materiales' => 'Aceros, perfiles, mallas y morteros con disponibilidad por volumen.',
            'maquinaria-y-equipos' => 'Equipos, bombas, generadores y criterios de selección.',
            'ferreteria-y-accesorios' => 'Abrazaderas, cables, mangueras y fittings para obra.',
            'insumos-de-faena' => 'Aseo industrial, vestuario, señalización y botiquín.',
        ];
    }
}
