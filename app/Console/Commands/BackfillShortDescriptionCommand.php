<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\SearchText;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class BackfillShortDescriptionCommand extends Command
{
    private const MAX_LENGTH = 500;

    protected $signature = 'obrava:backfill-short-description
                            {--dry-run : Solo cuenta los productos que se actualizarían}
                            {--chunk=200 : Tamaño del lote}';

    protected $description = 'Completa short_description con la descripción limpia de los productos que no la tienen';

    public function handle(): int
    {
        $chunk = max(50, min(1000, (int) $this->option('chunk')));
        $dryRun = (bool) $this->option('dry-run');

        $base = Product::query()
            ->where(function (Builder $query): void {
                $query->whereNull('short_description')
                    ->orWhere('short_description', '');
            })
            ->whereNotNull('description')
            ->where('description', '<>', '');

        $total = (clone $base)->count();

        if ($total === 0) {
            $this->info('No hay productos pendientes de descripción corta.');

            return self::SUCCESS;
        }

        $updated = 0;
        $processed = 0;
        $bar = $this->output->createProgressBar($total);

        $base->select(['id', 'description'])
            ->chunkById($chunk, function ($products) use ($dryRun, &$updated, &$processed, $bar): void {
                foreach ($products as $product) {
                    $processed++;

                    $short = $this->shortDescription((string) $product->description);

                    if ($short === '') {
                        $bar->advance();

                        continue;
                    }

                    if ($dryRun) {
                        $updated++;
                        $bar->advance();

                        continue;
                    }

                    $product->forceFill(['short_description' => $short])->saveQuietly();
                    $updated++;
                    $bar->advance();
                }
            });

        $bar->finish();
        $this->newLine();

        $this->info($dryRun
            ? "Dry run: {$updated} de {$processed} productos se actualizarían."
            : "Actualizados {$updated} de {$processed} productos.");

        return self::SUCCESS;
    }

    private function shortDescription(string $description): string
    {
        $clean = SearchText::cleanDescription($description);
        $clean = trim((string) preg_replace('/\s+/u', ' ', $clean));

        if ($clean === '') {
            return '';
        }

        if (mb_strlen($clean) <= self::MAX_LENGTH) {
            return $clean;
        }

        return mb_substr($clean, 0, self::MAX_LENGTH - 3).'...';
    }
}
