<?php

namespace App\Console\Commands;

use App\Enums\ProductAvailability;
use App\Models\Product;
use Illuminate\Console\Command;

/**
 * Mantiene `availability` en "A pedido" y actualiza `lead_time_days` desde
 * el menor plazo informado en las ofertas activas.
 *
 * No existe integración de stock en vivo: la vitrina pública no usa
 * "Disponible" aunque el stock interno sea positivo.
 */
class BackfillAvailabilityCommand extends Command
{
    protected $signature = 'obrava:backfill-availability
                            {--dry-run : Muestra el resultado sin modificar productos}';

    protected $description = 'Mantiene disponibilidad pública A pedido y actualiza plazos informados';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $stats = [
            'total' => 0,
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
                    $stats['on_request']++;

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
