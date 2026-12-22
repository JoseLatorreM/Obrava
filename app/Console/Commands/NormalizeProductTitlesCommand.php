<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\Catalog\PriorityProductSelector;
use App\Services\Catalog\TitleNormalizer;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Normaliza los títulos del catálogo según la sección 7 del análisis
 * competitivo. Por defecto solo simula; con --apply guarda los cambios y
 * conserva el título original en `products.original_name`.
 */
class NormalizeProductTitlesCommand extends Command
{
    protected $signature = 'obrava:normalize-titles
                            {--apply : Guarda los títulos normalizados}
                            {--priority=0 : Procesar solo N productos prioritarios (destacados, RFQ y más vistos)}
                            {--limit=0 : Procesar solo N productos (0 = todos)}
                            {--sample=30 : Filas de muestra a imprimir}';

    protected $description = 'Normaliza títulos: sentence case, sin códigos de proveedor y máximo 70 caracteres';

    /**
     * @var array{scanned: int, changed: int, unchanged: int, review: int, locked: int, codes: int, all_caps: int, double_spaces: int}
     */
    private array $stats = [
        'scanned' => 0,
        'changed' => 0,
        'unchanged' => 0,
        'review' => 0,
        'locked' => 0,
        'codes' => 0,
        'all_caps' => 0,
        'double_spaces' => 0,
    ];

    /**
     * @var list<array{0: string, 1: string, 2: string}>
     */
    private array $sample = [];

    public function handle(TitleNormalizer $normalizer, PriorityProductSelector $selector): int
    {
        $apply = (bool) $this->option('apply');
        $priority = max(0, (int) $this->option('priority'));
        $limit = max(0, (int) $this->option('limit'));
        $sampleSize = max(0, (int) $this->option('sample'));
        $priorityIds = $priority > 0 ? $selector->select($priority)['ids'] : [];

        $query = Product::query()->with('brand');

        if ($priority > 0) {
            $query->whereIn('id', $priorityIds);
        }

        $query->orderBy('id')
            ->chunkById(200, function ($products) use ($normalizer, $apply, $limit, $sampleSize): bool {
                foreach ($products as $product) {
                    if ($limit > 0 && $this->stats['scanned'] >= $limit) {
                        return false;
                    }

                    $this->stats['scanned']++;

                    if ($product->isFieldLocked('name')) {
                        $this->stats['locked']++;

                        continue;
                    }

                    if (preg_match('/\p{L}/u', $product->name) === 1
                        && mb_strtoupper($product->name, 'UTF-8') === $product->name) {
                        $this->stats['all_caps']++;
                    }

                    if (preg_match('/\s{2,}/u', $product->name) === 1) {
                        $this->stats['double_spaces']++;
                    }

                    $result = $normalizer->normalize($product->name, $product->brand?->name);

                    if ($result->needsReview()) {
                        $this->stats['review']++;
                        $this->addSample($product->name, $result->title, 'revisión: '.$result->reviewReason, $sampleSize);

                        continue;
                    }

                    if (! $result->changed()) {
                        $this->stats['unchanged']++;

                        continue;
                    }

                    $this->stats['changed']++;

                    if ($result->extractedCode !== null) {
                        $this->stats['codes']++;
                    }

                    $this->addSample($product->name, $result->title, 'normalizado', $sampleSize);

                    if ($apply) {
                        // Query builder: no dispara HasSlug, así el slug publicado no cambia.
                        Product::query()->whereKey($product->id)->update([
                            'name' => $result->title,
                            'original_name' => $product->original_name ?: $product->name,
                        ]);
                    }
                }

                return true;
            });

        $this->renderReport($apply, $limit, $priority);

        return self::SUCCESS;
    }

    private function addSample(string $original, string $normalized, string $status, int $sampleSize): void
    {
        if ($sampleSize === 0 || count($this->sample) >= $sampleSize) {
            return;
        }

        $this->sample[] = [
            Str::limit($original, 70),
            Str::limit($normalized, 70),
            $status,
        ];
    }

    private function renderReport(bool $apply, int $limit, int $priority = 0): void
    {
        $this->table(['Métrica', 'Valor'], [
            ['Productos revisados', (string) $this->stats['scanned']],
            ['Con cambios', (string) $this->stats['changed']],
            ['Sin cambios', (string) $this->stats['unchanged']],
            ['A revisión manual', (string) $this->stats['review']],
            ['Bloqueados por field lock', (string) $this->stats['locked']],
            ['Códigos extraídos del título', (string) $this->stats['codes']],
            ['Mayúsculas sostenidas (antes)', (string) $this->stats['all_caps']],
            ['Doble espacio (antes)', (string) $this->stats['double_spaces']],
            ['Modo', $apply ? 'aplicado' : 'simulación'],
            ['Prioritarios', $priority > 0 ? (string) $priority : 'todos'],
            ['Límite', $limit > 0 ? (string) $limit : 'todos'],
        ]);

        if ($this->sample !== []) {
            $this->table(['Título actual', 'Título normalizado', 'Estado'], $this->sample);
        }

        if (! $apply) {
            $this->warn('Simulación: no se modificó ningún título. Revisa la muestra y luego ejecuta con --apply.');
        }
    }
}
