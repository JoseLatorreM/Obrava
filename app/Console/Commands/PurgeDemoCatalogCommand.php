<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Retira el catálogo demo de la vista pública sin borrar registros ni URLs
 * indexadas. Los productos quedan inactivos y la ficha responde 410.
 */
class PurgeDemoCatalogCommand extends Command
{
    private const DEMO_BRAND_NAMES = ['Serie Técnica Demo', 'Serie Tecnica Demo'];

    private const DEMO_SUPPLIER_CODES = ['PROV-DEMO-A', 'PROV-DEMO-B'];

    protected $signature = 'obrava:purge-demo-catalog
                            {--dry-run : Muestra qué se desactivaría sin modificar datos}';

    protected $description = 'Desactiva el catálogo demo (Serie Técnica Demo) sin borrar productos ni URLs';

    public function handle(): int
    {
        $brandIds = Brand::query()->whereIn('name', self::DEMO_BRAND_NAMES)->pluck('id');
        $supplierIds = Supplier::query()->whereIn('code', self::DEMO_SUPPLIER_CODES)->pluck('id');

        $products = Product::query()
            ->where(function (Builder $query) use ($brandIds, $supplierIds): void {
                $query->whereIn('brand_id', $brandIds);

                if ($supplierIds->isNotEmpty()) {
                    $query->orWhereHas(
                        'offers',
                        fn (Builder $offers) => $offers->whereIn('supplier_id', $supplierIds),
                    );
                }
            })
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'is_active']);

        if ($products->isEmpty()) {
            $this->info('No se encontraron productos demo.');

            return self::SUCCESS;
        }

        $activeProducts = $products->where('is_active', true)->count();

        if ($this->option('dry-run')) {
            $this->table(['Métrica', 'Valor'], [
                ['Productos demo encontrados', (string) $products->count()],
                ['De ellos publicados', (string) $activeProducts],
            ]);

            $this->table(
                ['ID', 'Slug', 'Nombre'],
                $products->take(10)->map(fn (Product $product): array => [
                    (string) $product->id,
                    $product->slug,
                    $product->name,
                ])->all(),
            );

            $this->warn('Dry run: no se modificó ningún dato.');

            return self::SUCCESS;
        }

        Product::query()
            ->whereIn('id', $products->pluck('id'))
            ->update(['is_active' => false, 'is_featured' => false]);

        $offers = SupplierOffer::query()
            ->whereIn('supplier_id', $supplierIds)
            ->update(['is_active' => false]);

        $suppliers = Supplier::query()
            ->whereIn('id', $supplierIds)
            ->update(['is_active' => false, 'is_authorized_for_publication' => false]);

        $this->table(['Métrica', 'Valor'], [
            ['Productos demo desactivados', (string) $products->count()],
            ['Ofertas demo desactivadas', (string) $offers],
            ['Proveedores demo desactivados', (string) $suppliers],
        ]);

        $this->info('Catálogo demo retirado. Las URLs responden 410; no se borraron registros.');

        return self::SUCCESS;
    }
}
