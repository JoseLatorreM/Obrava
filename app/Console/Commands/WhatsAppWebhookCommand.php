<?php

namespace App\Console\Commands;

use App\Services\WhatsApp\Contracts\WhatsAppGateway;
use Illuminate\Console\Command;
use Throwable;

class WhatsAppWebhookCommand extends Command
{
    protected $signature = 'obrava:whatsapp-webhook {--url= : URL pública del webhook (por defecto la ruta webhooks.openwa)}';

    protected $description = 'Registra o actualiza el webhook de OpenWA para los mensajes entrantes.';

    public function handle(WhatsAppGateway $gateway): int
    {
        $url = (string) ($this->option('url') ?: route('webhooks.openwa'));
        $secret = (string) config('obrava.whatsapp.openwa.webhook_secret');

        if (! $gateway->isConfigured()) {
            $this->error('Falta configuración de OpenWA. Revisa OPENWA_BASE_URL, OPENWA_API_KEY y OPENWA_SESSION_ID.');

            return self::FAILURE;
        }

        if (strlen($secret) < 16) {
            $this->error('OPENWA_WEBHOOK_SECRET debe tener al menos 16 caracteres.');

            return self::FAILURE;
        }

        if (! str_starts_with($url, 'https://') && ! str_contains($url, 'localhost') && ! str_contains($url, '127.0.0.1')) {
            $this->warn('OpenWA exige HTTPS para webhooks remotos. Esta URL podría ser rechazada: '.$url);
        }

        try {
            $webhook = $gateway->saveWebhook($url, $secret, ['message.received']);
        } catch (Throwable $exception) {
            $this->error('No se pudo registrar el webhook: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Webhook registrado o actualizado.');
        $this->line('URL: '.($webhook['url'] ?? $url));
        $this->line('ID: '.($webhook['id'] ?? 'sin id'));
        $this->line('Eventos: '.implode(', ', (array) ($webhook['events'] ?? ['message.received'])));

        return self::SUCCESS;
    }
}
