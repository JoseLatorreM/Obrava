<?php

namespace App\Console\Commands;

use App\Models\Supplier;
use App\Services\SupplierImport\Masprot\MasprotCatalogImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportMasprotCatalogCommand extends Command
{
    protected $signature = 'obrava:import-masprot
                            {file : Excel PAR 35% de MASPROT}
                            {--limit=0 : Procesar solo las primeras N filas}';

    protected $description = 'Importa MASPROT en borrador con costo mixto (cotización 1/12 + junio)';

    public function handle(MasprotCatalogImporter $importer): int
    {
        $file = (string) $this->argument('file');

        if (! is_file($file) && is_file(base_path($file))) {
            $file = base_path($file);
        }

        if (! is_file($file)) {
            $this->error("No existe el archivo: {$file}");

            return self::FAILURE;
        }

        $supplier = Supplier::query()->where('code', 'MASPROT')->first();

        if (! $supplier) {
            $supplier = Supplier::create([
                'code' => 'MASPROT',
                'name' => 'MASPROT',
                'commercial_status' => 'activo',
                'technical_status' => 'planilla_manual',
                'connector_driver' => 'manual_xlsx',
                'base_url' => 'https://masprot.cl',
                'ttl_minutes' => 43200,
                'stock_buffer' => 0,
                'is_authorized_for_publication' => true,
                'is_active' => true,
            ]);
        }

        $supplier->update([
            'name' => 'MASPROT',
            'commercial_status' => 'activo',
            'technical_status' => 'planilla_manual',
            'connector_driver' => 'manual_xlsx',
            'base_url' => 'https://masprot.cl',
            'is_authorized_for_publication' => true,
            'is_active' => true,
            'ttl_minutes' => 43200,
            'settings' => array_merge($supplier->settings ?? [], [
                'contacto' => 'MASPROT / masprot@masprot.cl',
                'costo_vigente' => 'cotizacion_366481_2026-12-01',
                'referencia' => 'lista_par_35_junio_2026',
                'regla' => 'PAR x 0.65 = costo neto; no doble descuento',
            ]),
        ]);

        $this->info('Importando MASPROT (borrador, costo mixto)...');

        try {
            $batch = $importer->import($file, $supplier, (int) $this->option('limit'));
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
            ['Publicado', 'no (borrador)'],
        ]);

        foreach (array_slice($batch->errors ?? [], 0, 5) as $error) {
            $this->warn('  - '.json_encode($error, JSON_UNESCAPED_UNICODE));
        }

        return self::SUCCESS;
    }
}
