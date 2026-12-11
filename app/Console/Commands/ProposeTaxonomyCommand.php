<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\SupplierImportBatch;
use App\Services\Taxonomy\TaxonomyProposalClassifier;
use Illuminate\Console\Command;

/**
 * Genera propuestas de categoría V4.3 para productos sin taxonomía.
 * Por defecto escribe propuestas pendientes; no modifica productos.
 */
class ProposeTaxonomyCommand extends Command
{
    protected $signature = 'obrava:propose-taxonomy
                            {--batch= : ID del lote de importación que dispara la propuesta}
                            {--limit=0 : Máximo de productos a procesar}
                            {--no-ai : Solo clasificación determinística}
                            {--force : Recalcula propuestas rechazadas o aplicadas}
                            {--dry-run : Muestra el resultado sin guardar propuestas}';

    protected $description = 'Genera propuestas de categoría V4.3 para productos sin taxonomía';

    public function handle(TaxonomyProposalClassifier $classifier): int
    {
        $batch = null;
        $batchId = (int) $this->option('batch');

        if ($batchId > 0) {
            $batch = SupplierImportBatch::query()->find($batchId);

            if (! $batch) {
                $this->error("No existe el lote de importación {$batchId}.");

                return self::FAILURE;
            }
        }

        $limit = max(0, (int) $this->option('limit'));
        $useAi = ! (bool) $this->option('no-ai');
        $force = (bool) $this->option('force');
        $dryRun = (bool) $this->option('dry-run');

        $stats = ['total' => 0, 'matcher' => 0, 'rule' => 0, 'offer' => 0, 'ai' => 0, 'review' => 0, 'manual' => 0];
        $samples = [];
        $processed = 0;

        Product::query()
            ->where(function ($query): void {
                $query->whereNull('category_id')
                    ->orWhereHas('category', fn ($category) => $category->whereNull('taxonomy_code'));
            })
            ->with(['brand:id,name', 'offers:id,product_id,category_name'])
            ->orderBy('id')
            ->chunkById(50, function ($products) use (
                $classifier,
                $batch,
                $useAi,
                $force,
                $dryRun,
                $limit,
                &$stats,
                &$samples,
                &$processed,
            ): bool {
                foreach ($products as $product) {
                    if ($limit > 0 && $processed >= $limit) {
                        return false;
                    }

                    if ($dryRun) {
                        $preview = $classifier->preview($product, $useAi);
                        $method = $preview['method'];
                        $code = $preview['code'];
                        $confidence = $preview['confidence'];
                    } else {
                        $proposal = $classifier->proposeForProduct($product, $batch, $useAi, $force);
                        $method = $proposal->method;
                        $code = $proposal->proposed_code;
                        $confidence = $proposal->confidence;
                    }

                    $stats['total']++;
                    $stats[$method] = ($stats[$method] ?? 0) + 1;

                    if (count($samples) < 25) {
                        $samples[] = [
                            mb_substr($product->name, 0, 50),
                            (string) ($code ?? '—'),
                            $method,
                            (string) $confidence,
                        ];
                    }

                    $processed++;
                }

                return true;
            });

        $this->table(['Métrica', 'Valor'], [
            ['Lote', $batch ? "#{$batch->id} {$batch->filename}" : 'Todos los pendientes'],
            ['Productos procesados', (string) $stats['total']],
            ['Guía IA', (string) $stats['matcher']],
            ['Regla curada', (string) $stats['rule']],
            ['Categoría de oferta', (string) $stats['offer']],
            ['IA (revisión)', (string) $stats['ai']],
            ['Sin clasificar', (string) $stats['review']],
            ['Modo', $dryRun ? 'simulación' : 'propuestas guardadas'],
        ]);

        if ($samples !== []) {
            $this->table(['Producto', 'Código', 'Método', 'Confianza'], $samples);
        }

        if ($dryRun) {
            $this->warn('Simulación: no se escribieron propuestas. Ejecuta sin --dry-run para guardarlas.');
        } else {
            $this->info('Propuestas guardadas como pendientes. Revísalas en Catálogo → Propuestas de categoría.');
        }

        return self::SUCCESS;
    }
}
