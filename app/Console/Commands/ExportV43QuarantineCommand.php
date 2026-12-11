<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Services\Taxonomy\TaxonomyV43Matcher;
use App\Support\TaxonomyV43;
use App\Support\TaxonomyV43OfferMap;
use App\Support\TaxonomyV43RecoveryRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Exporta una propuesta de clasificación V4.3 para los productos que quedaron
 * en cuarentena. Usa el `category_name` de las ofertas de proveedor (la fuente
 * más cercana a la categoría original) y la Guía IA como respaldo.
 *
 * No modifica productos: deja CSV + resumen para revisión en otra sesión.
 */
class ExportV43QuarantineCommand extends Command
{
    protected $signature = 'obrava:export-v43-quarantine
                            {--path= : Directorio de salida (por defecto storage/imports/v43-recovery)}';

    protected $description = 'Exporta propuesta V4.3 para productos en cuarentena (CSV)';

    private const OUTPUT_DIRECTORY = 'storage/imports/v43-recovery';

    public function handle(TaxonomyV43Matcher $matcher): int
    {
        $directory = $this->resolveOutputDirectory();
        File::ensureDirectoryExists($directory);

        $csvPath = $directory.'/quarantine-proposed.csv';
        $summaryPath = $directory.'/README.md';
        $handle = fopen($csvPath, 'w');

        if ($handle === false) {
            $this->error('No se pudo abrir el CSV de salida.');

            return self::FAILURE;
        }

        fputcsv($handle, ['product_id', 'product_name', 'legacy_category', 'offer_categories', 'target_code', 'target_path', 'method', 'score'], ',', '"', '');

        $legacyIds = Category::query()->whereNull('taxonomy_code')->pluck('id');
        $stats = ['total' => 0, 'offer' => 0, 'guide' => 0, 'rule' => 0, 'review' => 0];
        $unresolvedCategories = [];

        Product::query()
            ->whereIn('category_id', $legacyIds)
            ->with([
                'category:id,name,slug',
                'brand:id,name',
                'offers' => fn ($query) => $query->whereNotNull('category_name')->select(['id', 'product_id', 'category_name']),
            ])
            ->orderBy('id')
            ->chunkById(200, function ($products) use ($handle, $matcher, &$stats, &$unresolvedCategories): void {
                foreach ($products as $product) {
                    $categories = $product->offers
                        ->pluck('category_name')
                        ->filter()
                        ->map(static fn (string $name): string => trim($name))
                        ->unique()
                        ->values()
                        ->all();

                    $productText = trim($product->name.' '.($product->brand?->name ?? ''));

                    // 1) El nombre del producto manda: es la señal más confiable.
                    $match = $matcher->match($productText);
                    $method = 'product_guide';
                    $score = $match['score'] ?? 0;

                    // 2) Categoría de oferta curada (coincidencia exacta, sin
                    //    contenciones parciales que confundan "CERRADURAS" con
                    //    "Cerraduras electrónicas" o "PISTOLAS" con "Pistolas de calor".
                    if ($match === null) {
                        $match = $this->matchOfferCategories($categories);
                        $method = 'offer_category';
                        $score = $match['score'] ?? 0;
                    }

                    // 3) La Guía IA con el texto combinado como respaldo.
                    if ($match === null) {
                        $match = $matcher->match(trim($productText.' '.implode(' ', $categories)));
                        $method = 'offer_category';
                        $score = $match['score'] ?? 0;
                    }

                    // 4) Reglas curadas de la segunda pasada de recuperación.
                    if ($match === null) {
                        $code = TaxonomyV43RecoveryRules::resolve($productText, $categories);

                        if ($code !== null && TaxonomyV43::byCode($code) !== null) {
                            $match = ['code' => $code, 'score' => 80];
                            $method = 'rule';
                            $score = 80;
                        }
                    }

                    if ($match === null) {
                        $method = 'review';
                        $stats['review']++;

                        foreach ($categories as $category) {
                            $unresolvedCategories[$category] = ($unresolvedCategories[$category] ?? 0) + 1;
                        }
                    } else {
                        $key = $method === 'offer_category' ? 'offer' : ($method === 'product_guide' ? 'guide' : 'rule');
                        $stats[$key]++;
                    }

                    $node = $match !== null ? TaxonomyV43::byCode($match['code']) : null;

                    fputcsv($handle, [
                        $product->id,
                        $product->name,
                        $product->category?->name,
                        implode(' | ', $categories),
                        $match['code'] ?? '',
                        $node['path'] ?? '',
                        $method,
                        $score,
                    ], ',', '"', '');

                    $stats['total']++;
                }
            });

        fclose($handle);

        arsort($unresolvedCategories);
        $top = array_slice($unresolvedCategories, 0, 30, true);

        $summary = "# Recuperación V4.3 · productos en cuarentena\n\n";
        $summary .= "Generado: ".now()->format('Y-m-d H:i')."\n\n";
        $summary .= "| Método | Productos |\n|---|---:|\n";
        $summary .= "| Categoría de oferta | {$stats['offer']} |\n";
        $summary .= "| Guía IA por nombre | {$stats['guide']} |\n";
        $summary .= "| Reglas curadas | {$stats['rule']} |\n";
        $summary .= "| Revisar | {$stats['review']} |\n";
        $summary .= "| Total | {$stats['total']} |\n\n";
        $summary .= "## Categorías de oferta sin resolver (top 30)\n\n";

        foreach ($top as $name => $count) {
            $summary .= "- {$name}: {$count}\n";
        }

        $summary .= "\n## Cómo continuar\n\n";
        $summary .= "1. Revisar `quarantine-proposed.csv` y corregir `target_code` en los casos dudosos.\n";
        $summary .= "2. Simular la aplicación con `php artisan obrava:apply-v43-proposal` (no escribe).\n";
        $summary .= "3. Aplicar solo las filas aprobadas con `php artisan obrava:apply-v43-proposal --apply`; los casos `review` se omiten por defecto.\n";
        $summary .= "4. No publicar automáticamente los casos marcados `review`.\n";

        File::put($summaryPath, $summary);
        File::put($directory.'/offer-unresolved.csv', $this->csvFromCounts($unresolvedCategories));

        $this->table(['Métrica', 'Valor'], [
            ['Productos exportados', (string) $stats['total']],
            ['Resueltos por categoría de oferta', (string) $stats['offer']],
            ['Resueltos por Guía IA', (string) $stats['guide']],
            ['Resueltos por reglas curadas', (string) $stats['rule']],
            ['Para revisión', (string) $stats['review']],
            ['CSV', $csvPath],
            ['Resumen', $summaryPath],
        ]);

        return self::SUCCESS;
    }

    /**
     * Resuelve la categoría de oferta con el mapa curado y valida que el nodo
     * exista en el maestro V4.3.
     *
     * @param  list<string>  $categories
     * @return array{code: string, score: int}|null
     */
    private function matchOfferCategories(array $categories): ?array
    {
        foreach ($categories as $category) {
            $code = TaxonomyV43OfferMap::resolve($category);

            if ($code === null || TaxonomyV43::byCode($code) === null) {
                continue;
            }

            return ['code' => $code, 'score' => 95];
        }

        return null;
    }

    private function resolveOutputDirectory(): string
    {
        $path = (string) ($this->option('path') ?: self::OUTPUT_DIRECTORY);

        return str_starts_with($path, '/') ? $path : base_path($path);
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function csvFromCounts(array $counts): string
    {
        $lines = ["category_name,products"];

        foreach ($counts as $name => $count) {
            $lines[] = '"'.str_replace('"', '""', $name).'",'.$count;
        }

        return implode("\n", $lines)."\n";
    }
}
