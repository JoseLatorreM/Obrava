<?php

namespace App\Services\WhatsApp\Contracts;

interface WhatsAppGateway
{
    public function isConfigured(): bool;

    public function sendText(string $phone, string $text, ?string $idempotencyKey = null, ?string $chatId = null): void;

    public function sessionStatus(): ?string;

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
