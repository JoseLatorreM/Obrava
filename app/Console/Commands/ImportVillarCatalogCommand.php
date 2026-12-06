<?php

namespace App\Console\Commands;

use App\Models\Supplier;
use App\Services\SupplierImport\Villar\VillarCatalogImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportVillarCatalogCommand extends Command
{
    protected $signature = 'obrava:import-villar
                            {file : CSV de Villar/O Higgins}
                            {--limit=0 : Procesar solo los primeros N SKU}
                            {--publish : Publicar ofertas (por defecto quedan en borrador)}';

    protected $description = 'Importa el catálogo Villar como borrador (20% base, sin 10% pendiente)';

    public function handle(VillarCatalogImporter $importer): int
    {
        $file = (string) $this->argument('file');

        if (! is_file($file) && is_file(base_path($file))) {
            $file = base_path($file);
        }

        if (! is_file($file)) {
            $this->error("No existe el archivo: {$file}");

            return self::FAILURE;
        }

        $supplier = Supplier::query()->where('code', 'VILLAR')->first();
        $legacy = Supplier::query()->where('code', 'VILLAR-PEND')->first();

        if (! $supplier && $legacy) {
            $legacy->update(['code' => 'VILLAR']);
            $supplier = $legacy;
        } elseif ($supplier && $legacy) {
            $legacy->update(['code' => 'VILLAR-OLD', 'is_active' => false]);
        }

        if (! $supplier) {
            $supplier = Supplier::create([
                'code' => 'VILLAR',
                'name' => "Hermanos Villar - O'Higgins Herramientas",
                'commercial_status' => 'activo',
                'technical_status' => 'planilla_manual',
                'connector_driver' => 'manual_csv',
                'base_url' => 'https://www.ohigginsherramientas.cl',
                'ttl_minutes' => 1440,
                'stock_buffer' => 0,
                'is_authorized_for_publication' => true,
                'is_active' => true,
            ]);
        }

        $supplier->update([
            'name' => "Hermanos Villar - O'Higgins Herramientas",
            'commercial_status' => 'activo',
            'technical_status' => 'planilla_manual',
            'connector_driver' => 'manual_csv',
            'base_url' => 'https://www.ohigginsherramientas.cl',
            'is_authorized_for_publication' => true,
            'is_active' => true,
            'settings' => array_merge($supplier->settings ?? [], [
                'contacto' => 'Eduardo Quezada / Hermanos Villar',
                'lista' => '2026-11-27',
                'descuento_base' => 20,
                'descuento_contado_pendiente' => '10% (confirmar 30% aditivo vs 28% sucesivo)',
                'iva' => 'neto asumido, validar con factura/portal/API',
            ]),
        ]);

        $this->info("Importando Villar (borrador) desde ".basename($file).'...');

        try {
            $batch = $importer->import(
                $file,
                $supplier,
                (bool) $this->option('publish'),
                (int) $this->option('limit'),
            );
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
            ['Imágenes', (string) $batch->media_count],
            ['Publicado', $this->option('publish') ? 'sí' : 'no (borrador)'],
        ]);

        foreach (array_slice($batch->errors ?? [], 0, 5) as $error) {
            $this->warn('  - '.json_encode($error, JSON_UNESCAPED_UNICODE));
        }

        return self::SUCCESS;
    }
}
