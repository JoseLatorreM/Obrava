<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AttachPurityImagesCommand extends Command
{
    protected $signature = 'obrava:attach-purity-images
                            {map=resources/data/purity-images.json : JSON con el mapeo SKU → archivo}';

    protected $description = 'Copia fotos del catálogo Purity Eco al disco público y las asocia a cada producto';

    public function handle(): int
    {
        $path = (string) $this->argument('map');

        if (! is_file($path) && is_file(base_path($path))) {
            $path = base_path($path);
        }

        if (! is_file($path)) {
            $this->error("No existe el mapa: {$path}");

            return self::FAILURE;
        }

        $map = json_decode((string) file_get_contents($path), true);

        if (! is_array($map) || ! isset($map['source_dir'], $map['images'])) {
            $this->error('El JSON debe tener "source_dir" e "images".');

            return self::FAILURE;
        }

        $sourceDir = rtrim((string) $map['source_dir'], '/');

        if (! is_dir($sourceDir)) {
            $sourceDir = base_path($sourceDir);
        }

        $attached = 0;
        $missing = [];

        foreach ((array) $map['images'] as $sku => $file) {
            $source = $sourceDir.'/'.basename((string) $file);

            if (! is_file($source)) {
                $missing[] = "{$sku}: {$file}";

                continue;
            }

            $product = Product::query()
                ->where('sku', (string) $sku)
                ->whereHas('offers', fn ($query) => $query->whereHas('supplier', fn ($supplier) => $supplier->where('code', 'PURITY')))
                ->first();

            if (! $product) {
                $missing[] = "{$sku}: producto no encontrado";

                continue;
            }

            try {
                $extension = strtolower((string) pathinfo($source, PATHINFO_EXTENSION)) ?: 'png';
                $target = "products/purity/{$sku}.{$extension}";

                Storage::disk('public')->put($target, (string) file_get_contents($source));

                ProductImage::updateOrCreate(
                    ['product_id' => $product->id, 'sort_order' => 0],
                    ['path' => $target, 'source_url' => null],
                );

                $product->update(['has_authorized_image' => true]);
                $attached++;
            } catch (Throwable $exception) {
                $missing[] = "{$sku}: ".$exception->getMessage();
            }
        }

        $this->table(['Métrica', 'Valor'], [
            ['Fotos asociadas', (string) $attached],
            ['Sin asociar', (string) count($missing)],
            ['Disco', 'public/products/purity'],
        ]);

        foreach (array_slice($missing, 0, 10) as $item) {
            $this->warn('  - '.$item);
        }

        return self::SUCCESS;
    }
}
