<?php

namespace App\Console\Commands;

use App\Services\Seo\SeoFileGenerator;
use Illuminate\Console\Command;

class GenerateSeoFilesCommand extends Command
{
    protected $signature = 'obrava:generate-seo';

    protected $description = 'Genera sitemap.xml, robots.txt y llms.txt en public/';

    public function handle(SeoFileGenerator $generator): int
    {
        $files = $generator->write();

        $rows = [];

        foreach ($files as $path => $contents) {
            $rows[] = [
                str_replace(public_path().'/', '', $path),
                number_format(strlen($contents) / 1024, 1, ',', '.').' KB',
            ];
        }

        $this->table(['Archivo', 'Tamaño'], $rows);

        if (config('obrava.preview.noindex', true)) {
            $this->warn('OBRAVA_NOINDEX está activo: robots.txt bloquea todo el sitio.');
        }

        return self::SUCCESS;
    }
}
