<?php

namespace App\Console\Commands;

use App\Models\Supplier;
use App\Services\SupplierImport\Segma\SegmaCatalogImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportSegmaCatalogCommand extends Command
{
    protected $signature = 'obrava:import-segma
                            {file : Ruta del archivo XLSX de SEGMA}
                            {--no-media : No descargar fotos ni documentos}
                            {--create-supplier : Crear el proveedor SEGMA si no existe}';

    protected $description = 'Importa la lista de precios de SEGMA y enriquece fotos/documentos';

    public function handle(SegmaCatalogImporter $importer): int
    {
        $file = (string) $this->argument('file');

        if (! is_file($file) && is_file(base_path($file))) {
            $file = base_path($file);
        }

        if (! is_file($file)) {
            $this->error("No existe el archivo: {$file}");

            return self::FAILURE;
        }

        $supplier = Supplier::query()->where('code', 'SEGMA')->first();

        if (! $supplier) {
            if (! $this->option('create-supplier')) {
                $this->error('No existe el proveedor SEGMA. Usa --create-supplier.');

                return self::FAILURE;
            }

            $supplier = Supplier::create([
                'code' => 'SEGMA',
                'name' => 'SEGMA',
                'commercial_status' => 'activo',
                'technical_status' => 'planilla_manual',
                'connector_driver' => 'manual_xlsx',
                'ttl_minutes' => 1440,
                'stock_buffer' => 0,
                'is_authorized_for_publication' => true,
                'is_active' => true,
            ]);

            $this->info("Proveedor SEGMA creado (ID {$supplier->id}).");
        }

        $this->info('Importando '.basename($file).'...');

        try {
            $batch = $importer->import($file, $supplier, ! $this->option('no-media'));
        } catch (Throwable $exception) {
            $this->error('Falló la importación: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->table(['Métrica', 'Valor'], [
            ['Batch', '#'.$batch->id],
            ['Estado', $batch->status],
            ['Filas', (string) $batch->total_rows],
            ['Válidas', (string) $batch->valid_rows],
            ['Rechazadas', (string) $batch->rejected_rows],
            ['Productos creados', (string) $batch->imported_products],
            ['Ofertas creadas/actualizadas', (string) $batch->imported_offers],
            ['Adjuntos multimedia', (string) $batch->media_count],
        ]);

        foreach (array_slice($batch->errors ?? [], 0, 5) as $error) {
            $this->warn('  - '.json_encode($error, JSON_UNESCAPED_UNICODE));
        }

        return self::SUCCESS;
    }
}
