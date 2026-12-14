<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class WebpayStatusCommand extends Command
{
    protected $signature = 'obrava:webpay-status';

    protected $description = 'Muestra si Webpay está habilitado y si las credenciales son productivas';

    public function handle(): int
    {
        $environment = (string) config('transbank.environment', 'integration');
        $requested = (bool) config('transbank.requested', false);
        $enabled = (bool) config('transbank.enabled', false);
        $ready = (bool) config('transbank.credentials_ready', false);
        $integration = (bool) config('transbank.uses_integration_credentials', false);

        $credentialType = match (true) {
            ! $ready => 'inválidas o incompletas',
            $integration => 'integración (pruebas)',
            default => 'producción',
        };

        $this->table(['Dato', 'Valor'], [
            ['WEBPAY_ENABLED', $requested ? 'sí' : 'no'],
            ['Webpay operativo', $enabled ? 'sí' : 'no'],
            ['Ambiente', $environment],
            ['Credenciales', $credentialType],
            ['Commerce code', strlen((string) config('transbank.commerce_code')).' caracteres'],
            ['API key', strlen((string) config('transbank.api_key')).' caracteres'],
        ]);

        if (! $requested) {
            $this->warn('Webpay está apagado. Define WEBPAY_ENABLED=true cuando las credenciales productivas estén cargadas.');

            return self::SUCCESS;
        }

        if (! $ready) {
            $this->error('Webpay está solicitado pero no operativo.');

            if ($environment === 'production' || in_array($environment, ['live', 'produccion'], true)) {
                $this->line('En producción se requieren WEBPAY_COMMERCE_CODE y WEBPAY_API_KEY productivas de Transbank.');
                $this->line('No se permite operar producción con las credenciales de integración.');
            } else {
                $this->line('Revisa WEBPAY_COMMERCE_CODE y WEBPAY_API_KEY.');
            }

            return self::FAILURE;
        }

        if ($integration) {
            $this->warn('Credenciales de integración: sirven para probar, no para cobrar dinero real.');

            return self::SUCCESS;
        }

        if (! in_array($environment, ['production', 'live', 'produccion'], true)) {
            $this->warn('El ambiente configurado es de integración: aunque las credenciales sean productivas, no se cobrará dinero real.');

            return self::SUCCESS;
        }

        $this->info('Webpay Plus operativo con credenciales productivas.');

        return self::SUCCESS;
    }
}
