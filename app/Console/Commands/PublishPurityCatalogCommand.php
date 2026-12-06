<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;
use App\Services\PricingEngine;
use Illuminate\Console\Command;

class PublishPurityCatalogCommand extends Command
{
    protected $signature = 'obrava:publish-purity
                            {--limit=0 : Publicar solo los primeros N productos}';

    protected $description = 'Activa Purity Eco y publica precio referencial sin stock';

    public function handle(PricingEngine $pricing): int
    {
        $supplier = Supplier::query()->where('code', 'PURITY')->first();

        if (! $supplier) {
            $this->error('No existe el proveedor PURITY.');

            return self::FAILURE;
        }

        $ttlMinutes = 43200;

        $supplier->update([
            'ttl_minutes' => $ttlMinutes,
            'is_active' => true,
            'is_authorized_for_publication' => true,
        ]);

        SupplierOffer::query()
            ->where('supplier_id', $supplier->id)
            ->update([
                'is_active' => true,
                'expires_at' => now()->addMinutes($ttlMinutes),
            ]);

        Product::query()
            ->whereHas('offers', fn ($query) => $query->where('supplier_id', $supplier->id))
            ->update(['is_active' => true]);

        $query = Product::query()
            ->whereHas('offers', fn ($query) => $query->where('supplier_id', $supplier->id))
            ->orderBy('id');

        if ((int) $this->option('limit') > 0) {
            $query->limit((int) $this->option('limit'));
        }

        $total = (clone $query)->count();
        $done = 0;
        $priced = 0;

        $query->chunkById(200, function ($products) use ($pricing, $supplier, &$done, &$priced): void {
            foreach ($products as $product) {
                // El precio referencial usa la oferta detalle (MOQ 1), no el tramo mayorista.
                $offer = SupplierOffer::query()
                    ->where('product_id', $product->id)
                    ->where('supplier_id', $supplier->id)
                    ->where('is_active', true)
                    ->orderBy('moq')
                    ->orderBy('net_cost')
                    ->first();

                if (! $offer) {
                    continue;
                }

                $calc = $pricing->calculateLine(
                    unitCostNet: $offer->net_cost,
                    quantity: 1,
                    product: $product,
                    offer: $offer,
                );

                $product->update([
                    'price' => $calc['unit_net_price'],
                    'stock' => 0,
                    'synced_at' => now(),
                ]);

                $done++;

                if ($calc['unit_net_price'] > 0) {
                    $priced++;
                }
            }
        });

        $this->table(['Métrica', 'Valor'], [
            ['Ofertas PURITY activas', (string) SupplierOffer::where('supplier_id', $supplier->id)->where('is_active', true)->count()],
            ['Productos publicados', (string) Product::whereHas('offers', fn ($q) => $q->where('supplier_id', $supplier->id))->where('is_active', true)->count()],
            ['Productos con precio', "{$priced} de {$total}"],
            ['Recalculados', (string) $done],
            ['Stock', '0 / desconocido'],
            ['TTL (días)', (string) round($ttlMinutes / 1440)],
        ]);

        return self::SUCCESS;
    }
}
