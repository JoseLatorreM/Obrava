<?php

namespace App\Console\Commands;

use App\Models\Supplier;
use App\Services\SupplierImport\Purity\PurityCatalogImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportPurityCatalogCommand extends Command
{
    protected $signature = 'obrava:import-purity
                            {file : Lista de precios Purity Eco (.xlsx)}
                            {--publish : Deja el catálogo activo en lugar de borrador}
                            {--limit=0 : Procesar solo las primeras N filas}';

    protected $description = 'Importa Purity Eco desde su lista de precios por empaque';

    public function handle(PurityCatalogImporter $importer): int
    {
        $file = (string) $this->argument('file');

        if (! is_file($file) && is_file(base_path($file))) {
            $file = base_path($file);
        }

        if (! is_file($file)) {
            $this->error("No existe el archivo: {$file}");

            return self::FAILURE;
        }

        $supplier = Supplier::query()->where('code', 'PURITY')->first();

        if (! $supplier) {
            $supplier = Supplier::create([
                'code' => 'PURITY',
                'name' => 'Purity Eco',
                'commercial_status' => 'activo',
                'technical_status' => 'planilla_manual',
                'connector_driver' => 'manual_xlsx',
                'base_url' => 'https://purity.cl',
                'ttl_minutes' => 43200,
                'stock_buffer' => 0,
                'is_authorized_for_publication' => true,
                'is_active' => true,
            ]);
        }

        $supplier->update([
            'name' => 'Purity Eco',
            'commercial_status' => 'activo',
            'technical_status' => 'planilla_manual',
            'connector_driver' => 'manual_xlsx',
            'base_url' => 'https://purity.cl',
            'is_authorized_for_publication' => true,
            'is_active' => true,
            'ttl_minutes' => 43200,
            'settings' => array_merge($supplier->settings ?? [], [
                'contacto' => 'Comercial Purity Eco SPA / ventas@purity.cl / +56 9 5870 0939',
                'direccion' => 'San Pablo 2650, Santiago',
                'costo_vigente' => 'lista_purity_2026_12',
                'regla' => 'Precio por empaque con IVA incluido ÷ 1,19; detalle y mayorista como ofertas separadas',
                'despacho' => 'Gratis en Santiago sobre $350.000; mayorista desde $1.000.000',
            ]),
        ]);

        $publish = (bool) $this->option('publish');
        $this->info('Importando Purity Eco ('.($publish ? 'publicado' : 'borrador').')...');

        try {
            $batch = $importer->import($file, $supplier, $publish, (int) $this->option('limit'));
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
            ['Publicado', $publish ? 'sí' : 'no (borrador)'],
        ]);

        foreach (array_slice($batch->errors ?? [], 0, 5) as $error) {
            $this->warn('  - '.json_encode($error, JSON_UNESCAPED_UNICODE));
        }

        return self::SUCCESS;
    }
}
