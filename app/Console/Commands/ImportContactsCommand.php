<?php

namespace App\Console\Commands;

use App\Models\EmailList;
use App\Services\Mail\ContactImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportContactsCommand extends Command
{
    protected $signature = 'obrava:import-contacts
                            {file : Ruta del archivo CSV}
                            {--list=Prospectos : Nombre de la lista (se crea si no existe)}
                            {--source= : Origen del consentimiento, queda registrado en cada contacto}';

    protected $description = 'Importa contactos desde un CSV a una lista de correo';

    public function handle(ContactImporter $importer): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path) || ! is_readable($path)) {
            $this->error('No existe o no se puede leer: '.$path);

            return self::FAILURE;
        }

        $name = trim((string) $this->option('list')) ?: 'Prospectos';
        $source = trim((string) $this->option('source')) ?: 'importación manual';

        $list = EmailList::firstOrCreate(
            ['name' => $name],
            ['source' => $source],
        );

        try {
            $result = $importer->import($list, $path, $source);
        } catch (Throwable $exception) {
            $this->error('Error al importar: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Lista: {$list->name} (#{$list->id})");
        $this->table(
            ['Filas', 'Creados', 'Duplicados', 'Inválidos', 'Suprimidos'],
            [[$result->total, $result->created, $result->duplicates, $result->invalid, $result->suppressed]],
        );

        foreach ($result->errors as $error) {
            $this->warn($error);
        }

        return self::SUCCESS;
    }
}
