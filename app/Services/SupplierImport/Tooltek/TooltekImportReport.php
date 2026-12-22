<?php

namespace App\Services\SupplierImport\Tooltek;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Guarda el reporte por fila NUEVO / EXISTENTE / RETENIDO en el disco privado.
 */
final class TooltekImportReport
{
    /**
     * @param  array<string, int>  $stats
     * @param  list<array<string, mixed>>  $results
     */
    public function write(int $batchId, array $stats, array $results): string
    {
        $relative = 'tooltek/tooltek-import-'.$batchId.'.json';
        $payload = [
            'batch_id' => $batchId,
            'supplier' => 'TOOLTEK',
            'generated_at' => now()->toIso8601String(),
            'totals' => $stats,
            'rows' => $results,
        ];
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false || ! Storage::disk('local')->put($relative, $json)) {
            throw new RuntimeException('No se pudo escribir el reporte de importación Tooltek.');
        }

        return 'storage/app/private/'.$relative;
    }
}
