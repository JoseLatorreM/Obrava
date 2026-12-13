<?php

namespace App\Services\WhatsApp;

use App\Services\WhatsApp\Contracts\WhatsAppGateway;
use App\Support\Phone;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente HTTP del gateway OpenWA (self-hosted).
 *
 * La API usa el prefijo /api y autentica con la cabecera X-API-Key.
 */
final class OpenWaGateway implements WhatsAppGateway
{
    public function isConfigured(): bool
    {
        return (bool) config('obrava.whatsapp.enabled', false)
            && $this->baseUrl() !== ''
            && $this->apiKey() !== ''
            && $this->sessionId() !== '';
    }

    public function sendText(string $phone, string $text, ?string $idempotencyKey = null, ?string $chatId = null): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('OpenWA no está configurado (flag, URL, API key o sesión).');
        }

        $text = trim($text);

        if ($text === '') {
            return;
        }

        $limit = max(200, (int) config('obrava.whatsapp.max_reply_chars', 3500));
        $text = mb_substr($text, 0, $limit);

        $headers = [];
        $idempotencyKey = $this->sanitizeIdempotencyKey($idempotencyKey);

        if ($idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        $response = $this->request($headers)
            ->retry(2, 800, throw: false)
            ->post($this->sessionUrl('/messages/send-text'), [
                'chatId' => $chatId ?: Phone::chatId($phone),
                'text' => $text,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("OpenWA rechazó el envío (HTTP {$response->status()}): ".mb_substr($response->body(), 0, 300));
        }
    }

    public function sendDocument(
        string $phone,
        string $content,
        string $filename,
        string $mimetype = 'application/pdf',
        ?string $caption = null,
        ?string $idempotencyKey = null,
        ?string $chatId = null,
    ): void {
        if (! $this->isConfigured()) {
            throw new RuntimeException('OpenWA no está configurado (flag, URL, API key o sesión).');
        }

        if ($content === '') {
            throw new RuntimeException('El documento a enviar está vacío.');
        }

        $headers = [];
        $idempotencyKey = $this->sanitizeIdempotencyKey($idempotencyKey);

        if ($idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        $body = [
            'chatId' => $chatId ?: Phone::chatId($phone),
            'base64' => base64_encode($content),
            'mimetype' => $mimetype,
            'filename' => $this->sanitizeFilename($filename),
        ];

        $caption = trim((string) $caption);

        if ($caption !== '') {
            $body['caption'] = mb_substr($caption, 0, 1024);
        }

        $response = $this->request($headers)
            ->retry(2, 800, throw: false)
            ->post($this->sessionUrl('/messages/send-document'), $body);

        if (! $response->successful()) {
            throw new RuntimeException("OpenWA rechazó el documento (HTTP {$response->status()}): ".mb_substr($response->body(), 0, 300));
        }
    }

    public function sessionStatus(): ?string
    {
        $response = $this->request()->get($this->sessionUrl());

        if (! $response->successful()) {
            return null;
        }

        $status = $response->json('status');

        return is_string($status) ? $status : null;
    }

    public function downloadMedia(string $chatId, string $messageId): ?string
    {
        if (! $this->isConfigured() || $chatId === '' || $messageId === '') {
            return null;
        }

        $path = '/messages/'.rawurlencode($chatId).'/'.rawurlencode($messageId).'/media';

        $response = Http::withHeaders(['X-API-Key' => $this->apiKey()])
            ->timeout(max(10, (int) config('obrava.whatsapp.openwa.timeout_seconds', 25)))
            ->retry(2, 500, null, false)
            ->get($this->sessionUrl($path));

        if (! $response->successful()) {
            return null;
        }

        $body = $response->body();

        return $body === '' ? null : base64_encode($body);
    }

    public function listWebhooks(): array
    {
        $response = $this->request()->get($this->sessionUrl('/webhooks'));

        if (! $response->successful()) {
            throw new RuntimeException("OpenWA no permitió listar webhooks (HTTP {$response->status()}).");
        }

        $payload = $response->json();

        if (is_array($payload) && isset($payload['data']) && is_array($payload['data'])) {
            $payload = $payload['data'];
        }

        return is_array($payload) ? array_values(array_filter($payload, 'is_array')) : [];
    }

    public function saveWebhook(string $url, string $secret, array $events = ['message.received']): array
    {
        $existing = $this->findWebhookByUrl($url);
        $body = [
            'url' => $url,
            'events' => array_values($events),
            'secret' => $secret,
            'retryCount' => 4,
        ];

        $response = $existing !== null
            ? $this->request()->put($this->sessionUrl('/webhooks/'.$existing['id']), $body)
            : $this->request()->post($this->sessionUrl('/webhooks'), $body);

        if (! $response->successful()) {
            throw new RuntimeException("OpenWA rechazó el webhook (HTTP {$response->status()}): ".mb_substr($response->body(), 0, 300));
        }

        return is_array($response->json()) ? $response->json() : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findWebhookByUrl(string $url): ?array
    {
        foreach ($this->listWebhooks() as $webhook) {
            if (($webhook['url'] ?? null) === $url && isset($webhook['id'])) {
                return $webhook;
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function request(array $headers = []): PendingRequest
    {
        return Http::withHeaders(['X-API-Key' => $this->apiKey(), ...$headers])
            ->acceptJson()
            ->asJson()
            ->timeout(max(5, (int) config('obrava.whatsapp.openwa.timeout_seconds', 25)));
    }

    private function sessionUrl(string $suffix = ''): string
    {
        return $this->baseUrl().'/sessions/'.$this->sessionId().$suffix;
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('obrava.whatsapp.openwa.base_url'), '/');
    }

    private function apiKey(): string
    {
        return (string) config('obrava.whatsapp.openwa.api_key');
    }

    private function sessionId(): string
    {
        return (string) config('obrava.whatsapp.openwa.session_id');
    }

    private function sanitizeFilename(string $filename): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', basename($filename)) ?? '';
        $clean = trim($clean);
        $clean = mb_substr($clean, 0, 255);

        return $clean !== '' ? $clean : 'documento.pdf';
    }

    private function sanitizeIdempotencyKey(?string $key): ?string
    {
        if ($key === null || $key === '') {
            return null;
        }

        $clean = preg_replace('/[^\x21-\x7E]/', '', $key) ?? '';
        $clean = mb_substr($clean, 0, 255);

        return $clean !== '' ? $clean : null;
    }
}
