<?php

namespace App\Console\Commands;

use App\Services\WhatsApp\Contracts\WhatsAppGateway;
use Illuminate\Console\Command;
use Throwable;

class TestWhatsAppCommand extends Command
{
    protected $signature = 'obrava:test-whatsapp
        {phone? : Teléfono destino con código país, por ejemplo +56912345678}
        {--message= : Texto a enviar si se indica un teléfono}';

    protected $description = 'Muestra el estado de OpenWA y, opcionalmente, envía un mensaje de prueba.';

    public function handle(WhatsAppGateway $gateway): int
    {
        $this->line('WhatsApp habilitado: '.(config('obrava.whatsapp.enabled') ? 'sí' : 'no'));
        $this->line('Registro por WhatsApp: '.(config('obrava.whatsapp.registration_enabled') ? 'sí' : 'no'));
        $this->line('OpenWA URL: '.(string) config('obrava.whatsapp.openwa.base_url'));
        $this->line('Sesión: '.(string) config('obrava.whatsapp.openwa.session_id'));
        $this->line('API key configurada: '.(config('obrava.whatsapp.openwa.api_key') ? 'sí' : 'no'));
        $this->line('Webhook secret configurado: '.(config('obrava.whatsapp.openwa.webhook_secret') ? 'sí' : 'no'));

        if (! $gateway->isConfigured()) {
            $this->error('Falta configuración: revisa OBRAVA_WHATSAPP_ENABLED, OPENWA_BASE_URL, OPENWA_API_KEY y OPENWA_SESSION_ID.');

            return self::FAILURE;
        }

        try {
            $this->line('Estado de la sesión: '.($gateway->sessionStatus() ?? 'sin respuesta'));
        } catch (Throwable $exception) {
            $this->error('No se pudo consultar la sesión: '.$exception->getMessage());

            return self::FAILURE;
        }

        $phone = (string) $this->argument('phone');
        $message = (string) ($this->option('message') ?: 'Mensaje de prueba de OBRAVA BRAVO.');

        if ($phone === '') {
            return self::SUCCESS;
        }

        try {
            $gateway->sendText($phone, $message, 'obrava-test-'.now()->timestamp);
            $this->info("Mensaje enviado a {$phone}.");
        } catch (Throwable $exception) {
            $this->error('No se pudo enviar: '.$exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
