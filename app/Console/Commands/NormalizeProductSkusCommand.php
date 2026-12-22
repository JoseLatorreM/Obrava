<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Asigna el código interno OBR-XXXXXX a productos que aún exhiben un SKU
 * crudo de proveedor en `products.obrava_sku`.
 *
 * El código de proveedor se conserva en `products.sku`/`mpn` para compras y
 * reposición; nunca se borra. Simula por defecto; escribir con --apply.
 */
class NormalizeProductSkusCommand extends Command
{
    private const OBR_PATTERN = '/^OBR-[0-9]{6}$/';

    protected $signature = 'obrava:normalize-product-skus
                            {--apply : Escribe los códigos OBR internos}';

    protected $description = 'Normaliza obrava_sku a OBR-XXXXXX conservando el SKU del proveedor en campos internos';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $products = Product::query()
            ->orderBy('id')
            ->get(['id', 'obrava_sku', 'sku', 'mpn', 'name']);

        $usedCodes = [];
        $pending = [];

        foreach ($products as $product) {
            $code = trim((string) $product->obrava_sku);

            if (preg_match(self::OBR_PATTERN, $code) === 1) {
                $usedCodes[$code] = true;

                continue;
            }

            $pending[] = $product;
        }

        $changes = [];

        foreach ($pending as $product) {
            $target = sprintf('OBR-%06d', (int) $product->id);

            if (isset($usedCodes[$target])) {
                throw new RuntimeException("Colisión de código interno {$target} para el producto #{$product->id}.");
            }

            $usedCodes[$target] = true;
            $rawCode = trim((string) $product->obrava_sku);
            $providerSku = trim((string) $product->sku);

            if ($providerSku === '' && $rawCode !== '') {
                $providerSku = $rawCode;
            }

            $changes[] = [
                'id' => (int) $product->id,
                'target' => $target,
                'raw' => $rawCode,
                'provider_sku' => $providerSku,
                'name' => (string) $product->name,
            ];
        }

        if ($apply) {
            foreach ($changes as $change) {
                Product::query()->whereKey($change['id'])->update([
                    'obrava_sku' => $change['target'],
                    'sku' => $change['provider_sku'] !== '' ? $change['provider_sku'] : null,
                ]);
            }
        }

        $this->table(['Métrica', 'Valor'], [
            ['Productos revisados', (string) $products->count()],
            ['Con código OBR válido', (string) ($products->count() - count($pending))],
            ['A normalizar', (string) count($changes)],
            ['Modo', $apply ? 'aplicado' : 'simulación'],
        ]);

        foreach (array_slice($changes, 0, 15) as $change) {
            $this->line("  #{$change['id']} {$change['raw']} → {$change['target']} · {$change['name']}");
        }

        if (! $apply) {
            $this->warn('Simulación: no se modificó ningún producto. Usa --apply.');
        }

        return self::SUCCESS;
    }
}
