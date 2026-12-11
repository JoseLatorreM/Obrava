<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;

/**
 * Catálogos PDF públicos (lead magnet).
 *
 * Tres selecciones que cubren las 8 raíces de la taxonomía. No incluyen
 * precios: el visitante entrega sus datos y recibe una selección de referencia
 * para cotizar. El contenido se regenera desde el catálogo vigente.
 */
final class LeadCatalogs
{
    private const CATALOGS = [
        'epp-y-seguridad' => [
            'title' => 'EPP y seguridad en obra',
            'subtitle' => 'Protección para cabeza, visual, auditiva, respiratoria, manos, pies y trabajos en altura.',
            'description' => 'Una selección de referencia con los EPP y artículos de faena que más se cotizan. Revisa marca, unidad de venta, empaque y disponibilidad antes de armar tu requerimiento.',
            'roots' => ['seguridad-y-epp', 'insumos-de-faena'],
            'filename' => 'OBRAVA-catalogo-epp-y-seguridad.pdf',
        ],
        'ferreteria-y-fijaciones' => [
            'title' => 'Ferretería, fijaciones y herramientas',
            'subtitle' => 'Abrazaderas, cables, mangueras, pernos, anclajes, herramienta manual y medición.',
            'description' => 'Selección para mantenciones, montajes y obras que necesitan fijaciones y herramienta confiable. Incluye unidad de venta, empaque y disponibilidad por producto.',
            'roots' => ['ferreteria-y-accesorios', 'pernos-y-fijaciones', 'herramientas'],
            'filename' => 'OBRAVA-catalogo-ferreteria-y-fijaciones.pdf',
        ],
        'obra-y-maquinaria' => [
            'title' => 'Materiales, consumibles y maquinaria',
            'subtitle' => 'Aceros, perfiles, mallas, abrasivos, soldadura, lubricantes, equipos y bombas.',
            'description' => 'Selección para abastecer faena y taller: materiales, consumibles y equipos con datos públicos verificados. Ideal para preparar una lista de materiales antes de cotizar.',
            'roots' => ['materiales', 'consumibles', 'maquinaria-y-equipos'],
            'filename' => 'OBRAVA-catalogo-obra-y-maquinaria.pdf',
        ],
    ];

    /**
     * @return array<string, array{title: string, subtitle: string, description: string, roots: list<string>, filename: string}>
     */
    public static function all(): array
    {
        return self::CATALOGS;
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::CATALOGS);
    }

    /**
     * @return array{title: string, subtitle: string, description: string, roots: list<string>, filename: string}|null
     */
    public static function find(string $key): ?array
    {
        return self::CATALOGS[$key] ?? null;
    }

    /**
     * Etiquetas de las raíces incluidas, para mostrar en la página.
     *
     * @param  array{roots: list<string>}  $catalog
     * @return list<string>
     */
    public static function rootLabels(array $catalog): array
    {
        $names = array_column(Taxonomy::roots(), 'name', 'slug');

        return array_values(array_filter(array_map(
            fn (string $slug): ?string => $names[$slug] ?? null,
            $catalog['roots'],
        )));
    }

    /**
     * Productos vigentes del catálogo, priorizando destacados.
     *
     * @param  array{roots: list<string>}  $catalog
     * @return \Illuminate\Database\Eloquent\Collection<int, Product>
     */
    public static function products(array $catalog, int $limit = 120)
    {
        return self::query($catalog)
            ->with(['brand', 'category'])
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array{roots: list<string>}  $catalog
     */
    public static function productCount(array $catalog): int
    {
        return self::query($catalog)->count();
    }

    /**
     * @param  array{roots: list<string>}  $catalog
     * @return \Illuminate\Database\Eloquent\Builder<Product>
     */
    private static function query(array $catalog)
    {
        $rootIds = Category::query()
            ->whereNull('parent_id')
            ->whereIn('slug', $catalog['roots'])
            ->pluck('id')
            ->all();

        return Product::query()
            ->where('is_active', true)
            ->whereHas('category', function ($query) use ($rootIds): void {
                $query->whereIn('id', $rootIds)->orWhereIn('parent_id', $rootIds);
            });
    }
}
