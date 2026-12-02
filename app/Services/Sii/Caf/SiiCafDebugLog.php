<?php

namespace App\Services\Sii\Caf;

use Illuminate\Support\Facades\Storage;

/**
 * Guarda una copia del HTML de cada paso del portal SII para diagnóstico.
 *
 * Vive en el disco privado, porque incluye RUT, folios y datos de la empresa.
 * Si el almacenamiento falla, la solicitud continúa: el debug no debe romper
 * la operación tributaria.
 */
final class SiiCafDebugLog
{
    private string $directory;

    public function __construct(
        string $environment,
        string $rutEmisor,
        private readonly int $dteType,
    ) {
        $rut = preg_replace('/[^0-9K]/i', '', $rutEmisor) ?: 'sin-rut';
        $stamp = now()->format('Ymd-His').'-'.bin2hex(random_bytes(4));

        $this->directory = "sii/caf-requests/{$environment}/{$rut}/{$stamp}/{$dteType}";
    }

    public function save(string $name, string $content): void
    {
        try {
            $safeName = preg_replace('/[^a-z0-9._-]/i', '-', $name) ?: 'debug.html';
            Storage::disk('local')->put("{$this->directory}/{$safeName}", mb_substr($content, 0, 4_000_000));
        } catch (\Throwable) {
            // El diagnóstico es opcional: nunca debe interrumpir la solicitud.
        }
    }

    public function saveRaw(string $name, string $content): void
    {
        try {
            $safeName = preg_replace('/[^a-z0-9._-]/i', '-', $name) ?: 'debug.xml';
            Storage::disk('local')->put("{$this->directory}/{$safeName}", $content);
        } catch (\Throwable) {
            // El diagnóstico es opcional.
        }
    }

    public function directory(): string
    {
        return $this->directory;
    }
}
