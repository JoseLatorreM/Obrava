<?php

namespace App\Console\Commands;

use App\Enums\ProductAvailability;
use App\Models\Product;
use Illuminate\Console\Command;

/**
 * Calcula `availability` y `lead_time_days` para el catálogo existente a
 * partir del stock publicado y del menor plazo informado en las ofertas.
 */
class BackfillAvailabilityCommand extends Command
{
    protected $signature = 'obrava:backfill-availability
                            {--dry-run : Muestra el resultado sin modificar productos}';

    protected $description = 'Deriva disponibilidad y plazo desde el stock y las ofertas';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $stats = [
            'total' => 0,
            'in_stock' => 0,
            'on_request' => 0,
            'with_lead_time' => 0,
            'updated' => 0,
        ];

        Product::query()
            ->withMin(['offers as min_lead_time' => fn ($query) => $query->where('is_active', true)], 'lead_time_days')
            ->orderBy('id')
            ->chunkById(200, function ($products) use ($dryRun, &$stats): void {
                foreach ($products as $product) {
                    $availability = ProductAvailability::fromStock($product->stock);
                    $leadTime = $product->min_lead_time !== null ? (int) $product->min_lead_time : null;

                    $stats['total']++;

                    if ($availability === ProductAvailability::InStock) {
                        $stats['in_stock']++;
                    } else {
                        $stats['on_request']++;
                    }

                    if ($leadTime !== null) {
                        $stats['with_lead_time']++;
                    }

                    if ($dryRun) {
                        continue;
                    }

                    Product::query()->whereKey($product->id)->update([
                        'availability' => $availability->value,
                        'lead_time_days' => $leadTime,
                    ]);

                    $stats['updated']++;
                }
            });

        $this->table(['Métrica', 'Valor'], [
            ['Productos revisados', (string) $stats['total']],
            ['Disponibles (in_stock)', (string) $stats['in_stock']],
            ['A pedido (on_request)', (string) $stats['on_request']],
            ['Con plazo informado', (string) $stats['with_lead_time']],
            ['Actualizados', (string) $stats['updated']],
            ['Modo', $dryRun ? 'simulación' : 'aplicado'],
        ]);

        if ($dryRun) {
            $this->warn('Dry run: no se modificó ningún producto.');
        }

        return self::SUCCESS;
    }
}
