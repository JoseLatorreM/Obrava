<?php

namespace App\Console\Commands;

use App\Services\Mail\InboxSync;
use Illuminate\Console\Command;
use Throwable;

class SyncInboxCommand extends Command
{
    protected $signature = 'obrava:sync-inbox
                            {--refresh : Busca adjuntos en mensajes ya guardados}';

    protected $description = 'Lee las respuestas del buzón de ventas y las guarda en la bandeja';

    public function handle(InboxSync $inbox): int
    {
        try {
            $created = $inbox->sync((bool) $this->option('refresh'));
        } catch (Throwable $exception) {
            $this->error('No se pudo leer el buzón: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Mensajes nuevos: {$created}");

        return self::SUCCESS;
    }
}
