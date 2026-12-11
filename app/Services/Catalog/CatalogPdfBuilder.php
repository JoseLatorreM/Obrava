<?php

namespace App\Services\Catalog;

use App\Support\LeadCatalogs;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/**
 * Genera y cachea los PDF de los catálogos públicos.
 *
 * El PDF se arma desde el catálogo vigente, sin precios ni costos, y se
 * reutiliza por 24 horas para no regenerarlo en cada descarga.
 */
final class CatalogPdfBuilder
{
    private const CACHE_HOURS = 24;

    /**
     * @param  array{title: string, subtitle: string, description: string, roots: list<string>, filename: string}  $catalog
     */
    public function build(string $key, array $catalog): string
    {
        $path = $this->path($key);

        if (is_file($path) && filemtime($path) >= now()->subHours(self::CACHE_HOURS)->timestamp) {
            return $path;
        }

        File::ensureDirectoryExists(dirname($path));

        $pdf = Pdf::loadView('catalogos.pdf', [
            'catalog' => $catalog,
            'products' => LeadCatalogs::products($catalog),
            'generatedAt' => now(),
        ])->setPaper('a4');

        file_put_contents($path, $pdf->output());

        return $path;
    }

    public function buildByKey(string $key): string
    {
        $catalog = LeadCatalogs::find($key);

        if ($catalog === null) {
            throw new InvalidArgumentException("Catálogo desconocido: {$key}");
        }

        return $this->build($key, $catalog);
    }

    public function path(string $key): string
    {
        return storage_path('app/private/catalogos/'.$key.'.pdf');
    }
}
