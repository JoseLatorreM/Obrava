<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;
use Illuminate\Console\Command;

class PublishTooltekCatalogCommand extends Command
{
    private const SUPPLIER_CODE = 'TOOLTEK';

    private const TTL_MINUTES = 43200;

    protected $signature = 'obrava:publish-tooltek
                            {--limit=0 : Publicar solo los primeros N productos}';

    protected $description = 'Publica Tooltek en staging activando productos y ofertas sin recalcular el precio de lista';

    public function handle(): int
    {
        $supplier = Supplier::query()->where('code', self::SUPPLIER_CODE)->first();

        if (! $supplier) {
            $this->error('No existe el proveedor TOOLTEK.');

            return self::FAILURE;
        }

        $limit = max(0, (int) $this->option('limit'));
        $productIds = $this->targetProductIds($supplier, $limit);

        if ($productIds === []) {
            $this->error('No hay productos Tooltek importados para publicar.');

            return self::FAILURE;
        }

        $supplier->update([
            'ttl_minutes' => self::TTL_MINUTES,
            'is_active' => true,
            'is_authorized_for_publication' => true,
        ]);

        $offers = SupplierOffer::query()
            ->where('supplier_id', $supplier->id)
            ->whereIn('product_id', $productIds);

        (clone $offers)->update([
            'is_active' => true,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        $published = Product::query()
            ->whereIn('id', $productIds)
            ->update(['is_active' => true]);

        $this->table(['Métrica', 'Valor'], [
            ['Productos publicados', $published.' de '.count($productIds)],
            ['Ofertas activas', (string) (clone $offers)->where('is_active', true)->count()],
            ['Precio', 'conservado por presentación (sin recálculo de margen)'],
            ['Stock', 'sin confirmar (A pedido)'],
            ['Imágenes', '0 autorizadas (placeholder del catálogo)'],
            ['Revisión', 'ofertas mantienen needs_review; no auto-cotizan sin stock'],
        ]);

        return self::SUCCESS;
    }

    /**
     * @return list<int>
     */
    private function targetProductIds(Supplier $supplier, int $limit): array
    {
        $query = Product::query()
            ->whereHas('offers', fn ($query) => $query->where('supplier_id', $supplier->id))
            ->orderBy('id');

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }
}
