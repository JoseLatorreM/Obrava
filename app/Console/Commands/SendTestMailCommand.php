<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendTestMailCommand extends Command
{
    protected $signature = 'obrava:test-mail {email : Correo destino donde recibir la prueba}';

    protected $description = 'Envía un correo de prueba con la configuración SMTP actual de OBRAVA.CL';

    public function handle(): int
    {
        $recipient = (string) $this->argument('email');
        $mailer = (string) config('mail.default');
        $from = (string) config('mail.from.address');

        $this->info("Enviando correo de prueba usando mailer [{$mailer}] desde [{$from}] hacia [{$recipient}]...");

        try {
            Mail::raw(
                "Prueba de correo transaccional OBRAVA.CL — Soluciones industriales.\n\nLa configuración de salida de correo está operativa.",
                function ($message) use ($recipient): void {
                    $message->to($recipient)
                        ->subject('Prueba de configuración SMTP — OBRAVA.CL');
                }
            );

            $this->info('Correo procesado correctamente. Si MAIL_MAILER=log revisa storage/logs/laravel.log; si MAIL_MAILER=smtp revisa tu bandeja de entrada.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Error al enviar correo: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
