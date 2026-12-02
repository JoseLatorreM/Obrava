<?php

namespace App\Console\Commands;

use App\Services\Ai\Contracts\ChatCompletion;
use App\Support\AiStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Throwable;

class TestAiCommand extends Command
{
    protected $signature = 'obrava:test-ai';

    protected $description = 'Verifica configuración, migraciones y conexión con MiniMax';

    public function handle(ChatCompletion $client): int
    {
        $this->info('Proveedor: '.AiStatus::provider().' · Modelo: '.AiStatus::model());
        $this->line('Configuración (.env): '.($client->isConfigured() ? 'OK' : 'faltante'));
        $this->line('Flag de negocio (site.ai_assistant_enabled): '.(AiStatus::enabled() ? 'activo' : 'inactivo'));

        try {
            $tables = Schema::hasTable('ai_conversations') && Schema::hasTable('ai_messages');
            $this->line('Tablas IA: '.($tables ? 'OK' : 'faltan (ejecuta php artisan migrate)'));
        } catch (Throwable $e) {
            $this->warn('No se pudo verificar la base de datos: '.$e->getMessage());
        }

        $binary = (string) config('obrava.attachments.pdf_text_binary', 'pdftotext');
        $this->line('pdftotext ('.$binary.'): '.$this->binaryStatus($binary));

        if (! $client->isConfigured()) {
            $this->error('Falta OBRAVA_AI_ENABLED=true o MINIMAX_API_KEY.');

            return self::FAILURE;
        }

        try {
            $completion = $client->complete([
                ['role' => 'system', 'content' => 'Responde solo con la palabra OK.'],
                ['role' => 'user', 'content' => 'Prueba de conexión.'],
            ], [
                'temperature' => 0.0,
                'max_tokens' => 50,
            ]);

            $this->info('Respuesta: '.trim($completion->content));
            $this->line('Modelo: '.$completion->model.' · Latencia: '.$completion->latencyMs.' ms');
            $this->line('Uso: '.json_encode($completion->usage, JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Error MiniMax: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    private function binaryStatus(string $binary): string
    {
        if (str_contains($binary, DIRECTORY_SEPARATOR)) {
            return is_executable($binary) ? 'OK' : 'no encontrado';
        }

        try {
            return Process::run(['which', $binary])->successful() ? 'OK' : 'no encontrado';
        } catch (Throwable) {
            return 'no verificable';
        }
    }
}
