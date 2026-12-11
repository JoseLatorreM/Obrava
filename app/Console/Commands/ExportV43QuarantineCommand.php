<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Services\Taxonomy\TaxonomyV43Matcher;
use App\Support\SearchText;
use App\Support\TaxonomyV43;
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
    protected $signature = 'obrava:export-v43-quarantine';

    protected $description = 'Exporta propuesta V4.3 para productos en cuarentena (CSV)';

    /**
     * Categorías de oferta que son marcas, estados o genéricos; no sirven
     * para asignar una familia.
     *
     * @var list<string>
     */
    private const GENERIC_OFFER_CATEGORIES = [
        'accesorios', 'ofertas', 'marca', 'marca propia', 'juegos', 'kits',
        'ronix', 'smart tools', 'force', 'compac', 'einhell ofertas',
        'einhell_ofertas', 'varios', 'otros',
    ];

    public function handle(TaxonomyV43Matcher $matcher): int
    {
        $directory = storage_path('app/private/v43-recovery');
        File::ensureDirectoryExists($directory);

        $csvPath = $directory.'/quarantine-proposed.csv';
        $summaryPath = $directory.'/README.md';
        $handle = fopen($csvPath, 'w');

        if ($handle === false) {
            $this->error('No se pudo abrir el CSV de salida.');

            return self::FAILURE;
        }

        fputcsv($handle, ['product_id', 'product_name', 'legacy_category', 'offer_categories', 'target_code', 'target_path', 'method', 'score']);

        $legacyIds = Category::query()->whereNull('taxonomy_code')->pluck('id');
        $stats = ['total' => 0, 'offer' => 0, 'guide' => 0, 'review' => 0];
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

                    $match = $this->matchOfferCategory($categories);
                    $method = 'offer_category';
                    $score = $match['score'] ?? 0;

                    if ($match === null) {
                        $match = $matcher->match(implode(' ', array_merge([$product->name, $product->brand?->name], $categories)));
                        $method = 'product_guide';
                        $score = $match['score'] ?? 0;
                    }

                    if ($match === null) {
                        $method = 'review';
                        $stats['review']++;

                        foreach ($categories as $category) {
                            $unresolvedCategories[$category] = ($unresolvedCategories[$category] ?? 0) + 1;
                        }
                    } else {
                        $stats[$method === 'offer_category' ? 'offer' : 'guide']++;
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
                    ]);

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
        $summary .= "| Revisar | {$stats['review']} |\n";
        $summary .= "| Total | {$stats['total']} |\n\n";
        $summary .= "## Categorías de oferta sin resolver (top 30)\n\n";

        foreach ($top as $name => $count) {
            $summary .= "- {$name}: {$count}\n";
        }

        $summary .= "\n## Cómo continuar\n\n";
        $summary .= "1. Revisar `quarantine-proposed.csv` y corregir `target_code` en los casos dudosos.\n";
        $summary .= "2. Aplicar las propuestas con un comando que lea el CSV (o con `obrava:import-taxonomy-v43` una vez ajustadas las palabras clave).\n";
        $summary .= "3. No publicar automáticamente los casos marcados `review`.\n";

        File::put($summaryPath, $summary);
        File::put($directory.'/offer-unresolved.csv', $this->csvFromCounts($unresolvedCategories));

        $this->table(['Métrica', 'Valor'], [
            ['Productos exportados', (string) $stats['total']],
            ['Resueltos por categoría de oferta', (string) $stats['offer']],
            ['Resueltos por Guía IA', (string) $stats['guide']],
            ['Para revisión', (string) $stats['review']],
            ['CSV', $csvPath],
            ['Resumen', $summaryPath],
        ]);

        return self::SUCCESS;
    }

    /**
     * Busca la categoría de oferta contra los nombres de subcategorías y familias.
     *
     * @param  list<string>  $categories
     * @return array{code: string, score: int}|null
     */
    private function matchOfferCategory(array $categories): ?array
    {
        $best = null;
        $bestScore = 0;

        foreach ($categories as $category) {
            $needle = SearchText::normalize($category);

            if (mb_strlen($needle) < 4 || in_array($needle, self::GENERIC_OFFER_CATEGORIES, true)) {
                continue;
            }

            foreach (TaxonomyV43::nodes() as $node) {
                if ((int) $node['level'] < 2) {
                    continue;
                }

                $name = SearchText::normalize((string) $node['name']);

                if ($name === '' || mb_strlen($name) < 4) {
                    continue;
                }

                if (! str_contains($name, $needle) && ! str_contains($needle, $name)) {
                    continue;
                }

                $score = mb_strlen($name);

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = ['code' => $node['code'], 'score' => $score];
                }
            }
        }

        return $bestScore >= 5 ? $best : null;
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
