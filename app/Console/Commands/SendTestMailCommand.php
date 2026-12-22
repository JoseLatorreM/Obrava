<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendTestMailCommand extends Command
{
    protected $signature = 'obrava:test-mail
                            {email : Correo destino donde recibir la prueba}
                            {--campaign : Usa el mailer de campañas (Resend) en lugar del SMTP transaccional}';

    protected $description = 'Envía un correo de prueba con el mailer transaccional o el de campañas';

    public function handle(): int
    {
        $recipient = (string) $this->argument('email');
        $campaign = (bool) $this->option('campaign');

        $mailer = $campaign
            ? 'campaigns'
            : ((string) config('obrava.mail.transactional_mailer') ?: (string) config('mail.default'));
        $from = $campaign
            ? (string) config('obrava.mail.campaign_from')
            : (string) (config('obrava.mail.inbox.username') ?: config('mail.from.address'));
        $fromName = $campaign
            ? (string) config('obrava.mail.campaign_from_name')
            : (string) config('mail.from.name');

        $subject = $campaign
            ? 'Prueba de campaña — OBRAVA.CL'
            : 'Prueba de correo transaccional — OBRAVA.CL';
        $body = $campaign
            ? "Prueba del canal de correo masivo de OBRAVA.CL.\n\nEste envío usa Resend y el remitente ventas@obrava.cl. Si lo recibes, el dominio está verificado y el cupo diario operativo."
            : "Prueba de correo transaccional OBRAVA.CL — Abastecimiento industrial B2B.\n\nLa configuración de salida de correo está operativa.";

        $this->info("Enviando prueba con mailer [{$mailer}] desde [{$from}] hacia [{$recipient}]...");

        try {
            Mail::mailer($mailer)->raw(
                $body,
                function ($message) use ($recipient, $from, $fromName, $subject): void {
                    $message->from($from, $fromName)
                        ->to($recipient)
                        ->subject($subject);
                }
            );

            $this->info('Correo procesado correctamente.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Error al enviar correo: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
