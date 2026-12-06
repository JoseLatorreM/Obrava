<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;
use App\Services\SupplierImportPipeline;
use Illuminate\Console\Command;

class PublishVillarCatalogCommand extends Command
{
    protected $signature = 'obrava:publish-villar
                            {--limit=0 : Publicar solo los primeros N productos (prueba)}';

    protected $description = 'Activa las ofertas Villar importadas y recalcula precio/stock';

    public function handle(SupplierImportPipeline $pipeline): int
    {
        $supplier = Supplier::query()->where('code', 'VILLAR')->first();

        if (! $supplier) {
            $this->error('No existe el proveedor VILLAR.');

            return self::FAILURE;
        }

        $ttlMinutes = 43200; // 30 días: la lista es mensual, no diaria.
        $supplier->update([
            'ttl_minutes' => $ttlMinutes,
            'is_active' => true,
            'is_authorized_for_publication' => true,
        ]);

        $offers = SupplierOffer::query()->where('supplier_id', $supplier->id);
        $offers->update([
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

        $query->chunkById(200, function ($products) use ($pipeline, &$done, &$priced): void {
            foreach ($products as $product) {
                $pipeline->refreshMasterPublishedSnapshot($product);
                $done++;

                if ($product->fresh()->price > 0) {
                    $priced++;
                }
            }
        });

        $this->table(['Métrica', 'Valor'], [
            ['Ofertas Villar activas', (string) SupplierOffer::where('supplier_id', $supplier->id)->where('is_active', true)->count()],
            ['Productos Villar publicados', (string) Product::whereHas('offers', fn ($q) => $q->where('supplier_id', $supplier->id))->where('is_active', true)->count()],
            ['Productos recalculados', "{$done} de {$total}"],
            ['Con precio publicado', (string) $priced],
            ['TTL (días)', (string) round($ttlMinutes / 1440)],
        ]);

        return self::SUCCESS;
    }
}
