<?php

namespace App\Console\Commands;

use App\Services\Catalog\CatalogPdfBuilder;
use App\Support\LeadCatalogs;
use Illuminate\Console\Command;
use Throwable;

class BuildLeadCatalogsCommand extends Command
{
    protected $signature = 'obrava:build-catalogs';

    protected $description = 'Genera y cachea los catálogos PDF públicos (sin precios)';

    public function handle(CatalogPdfBuilder $builder): int
    {
        $rows = [];

        foreach (LeadCatalogs::keys() as $key) {
            try {
                $started = microtime(true);
                $path = $builder->buildByKey($key);
                $rows[] = [
                    $key,
                    number_format((int) @filesize($path) / 1024, 1, ',', '.').' KB',
                    number_format((microtime(true) - $started) * 1000, 0, ',', '.').' ms',
                ];
            } catch (Throwable $exception) {
                $this->error("No se pudo generar {$key}: {$exception->getMessage()}");

                return self::FAILURE;
            }
        }

        $this->table(['Catálogo', 'Tamaño', 'Tiempo'], $rows);
        $this->info('Catálogos PDF generados en storage/app/private/catalogos.');

        return self::SUCCESS;
    }
}
