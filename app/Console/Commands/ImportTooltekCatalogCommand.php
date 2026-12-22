<?php

namespace App\Console\Commands;

use App\Models\Supplier;
use App\Services\SupplierImport\Tooltek\TooltekCatalogImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportTooltekCatalogCommand extends Command
{
    private const SUPPLIER_CODE = 'TOOLTEK';

    private const DEFAULT_COSTS_FILENAME = '02_Tooltek_Costos_Backend_CONFIDENCIAL.xlsx';

    private const TTL_MINUTES = 43200;

    protected $signature = 'obrava:import-tooltek
                            {file : CSV 03_ALTA_SOLO_STAGING.csv}
                            {--costs= : Excel privado 02 (por defecto junto al CSV)}
                            {--limit=0 : Procesar solo las primeras N filas}';

    protected $description = 'Importa Tooltek en staging/borrador (sin publicar ni asumir stock)';

    public function handle(TooltekCatalogImporter $importer): int
    {
        $file = $this->resolvePath((string) $this->argument('file'));

        if ($file === null) {
            $this->error('No existe el CSV de staging Tooltek.');

            return self::FAILURE;
        }

        $costsOption = trim((string) $this->option('costs'));
        $costsPath = $this->resolvePath($costsOption !== ''
            ? $costsOption
            : dirname($file).DIRECTORY_SEPARATOR.self::DEFAULT_COSTS_FILENAME);

        if ($costsPath === null) {
            $this->error('No existe el Excel privado de costos Tooltek (02).');

            return self::FAILURE;
        }

        $supplier = $this->supplier();
        $this->info('Importando Tooltek en staging (sin publicar ni asumir stock)...');

        try {
            $batch = $importer->import($file, $costsPath, $supplier, (int) $this->option('limit'));
        } catch (Throwable $exception) {
            $this->error('Falló la importación Tooltek: '.$exception->getMessage());

            return self::FAILURE;
        }

        $stats = $batch->stats ?? [];

        $this->table(['Métrica', 'Valor'], [
            ['Batch', '#'.$batch->id],
            ['Estado', $batch->status],
            ['Filas', (string) $batch->total_rows],
            ['Válidas', (string) $batch->valid_rows],
            ['Retenidas', (string) $batch->rejected_rows],
            ['NUEVO', (string) ($stats['new'] ?? 0)],
            ['EXISTENTE', (string) ($stats['existing'] ?? 0)],
            ['RETENIDO', (string) ($stats['retained'] ?? 0)],
            ['Productos creados', (string) $batch->imported_products],
            ['Ofertas creadas/actualizadas', (string) $batch->imported_offers],
            ['Reporte', (string) ($stats['report_path'] ?? '')],
            ['Publicado', 'no (staging)'],
        ]);

        foreach (array_slice($batch->errors ?? [], 0, 5) as $error) {
            $this->warn('  - '.json_encode($error, JSON_UNESCAPED_UNICODE));
        }

        return self::SUCCESS;
    }

    private function resolvePath(string $path): ?string
    {
        if (is_file($path)) {
            return $path;
        }

        $basePath = base_path($path);

        return is_file($basePath) ? $basePath : null;
    }

    private function supplier(): Supplier
    {
        $supplier = Supplier::query()->where('code', self::SUPPLIER_CODE)->first();

        if ($supplier === null) {
            $supplier = Supplier::create([
                'code' => self::SUPPLIER_CODE,
                'name' => 'Tooltek',
                'commercial_status' => 'en_evaluacion',
                'technical_status' => 'planilla_manual',
                'connector_driver' => 'manual_csv',
                'base_url' => 'https://www.tooltek.cl',
                'ttl_minutes' => self::TTL_MINUTES,
                'stock_buffer' => 0,
                'is_authorized_for_publication' => false,
                'is_active' => true,
            ]);
        }

        $supplier->update([
            'settings' => array_merge($supplier->settings ?? [], [
                'contacto' => 'Tooltek / www.tooltek.cl',
                'carga' => 'controlada_2026_12_22',
                'regla' => 'Precio público = lista neta original por presentación; IVA 19% una sola vez; costo privado solo backend; sin publicar hasta validar stock, precio y foto.',
                'estado' => 'staging; publicar=0; stock por confirmar',
            ]),
        ]);

        return $supplier;
    }
}
