<?php

namespace App\Services\WhatsApp\Contracts;

interface WhatsAppGateway
{
    public function isConfigured(): bool;

    public function sendText(string $phone, string $text, ?string $idempotencyKey = null, ?string $chatId = null): void;

    /**
     * Envía un archivo (documento) por WhatsApp.
     *
     * @param  string  $content  Contenido binario del archivo.
     */
    public function sendDocument(
        string $phone,
        string $content,
        string $filename,
        string $mimetype = 'application/pdf',
        ?string $caption = null,
        ?string $idempotencyKey = null,
        ?string $chatId = null,
    ): void;

    public function sessionStatus(): ?string;

    /**
     * Descarga el archivo de un mensaje y lo devuelve en base64, o null si no
     * está disponible (media eliminado, mensaje propio o error del gateway).
     */
    public function downloadMedia(string $chatId, string $messageId): ?string;

    /**
     * @return list<array<string, mixed>>
     */
    public function listWebhooks(): array;

    /**
     * Crea o actualiza el webhook de la sesión para la URL indicada.
     *
     * @param  list<string>  $events
     * @return array<string, mixed>
     */
    public function saveWebhook(string $url, string $secret, array $events = ['message.received']): array;
}
