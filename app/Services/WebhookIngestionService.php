<?php

namespace App\Services;

use App\Models\WebhookEvent;
use RuntimeException;

class WebhookIngestionService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Verifies HMAC signature, anti-replay timestamp, and idempotency by (provider, event_id) (AC07).
     *
     * @param  callable(array<string, mixed>): void  $handler
     * @return array{duplicate: bool, processed: bool}
     */
    public function handle(
        string $provider,
        string $eventId,
        string $rawPayload,
        string $signature,
        int $timestamp,
        callable $handler,
    ): array {
        $tolerance = (int) config('obrava.webhooks.tolerance_seconds', 300);
        if (abs(time() - $timestamp) > $tolerance) {
            throw new RuntimeException('Webhook rechazado por ventana antireplay vencida.');
        }

        $secret = (string) config('obrava.webhooks.secret');
        $expected = hash_hmac('sha256', "{$timestamp}.{$rawPayload}", $secret);

        if (! hash_equals($expected, $signature)) {
            throw new RuntimeException('Firma de webhook inválida.');
        }

        $existing = WebhookEvent::where('provider', $provider)
            ->where('event_id', $eventId)
            ->first();

        if ($existing) {
            return ['duplicate' => true, 'processed' => false];
        }

        $record = WebhookEvent::create([
            'provider' => $provider,
            'event_id' => $eventId,
            'signature_valid' => true,
            'payload_hash' => hash('sha256', $rawPayload),
            'status' => 'processing',
        ]);

        try {
            $decoded = json_decode($rawPayload, true);
            $handler(is_array($decoded) ? $decoded : []);

            $record->update([
                'status' => 'processed',
                'processed_at' => now(),
            ]);

            return ['duplicate' => false, 'processed' => true];
        } catch (\Throwable $e) {
            $record->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            $this->audit->log('webhook.failed', $record, after: ['provider' => $provider, 'event_id' => $eventId, 'error' => $e->getMessage()]);

            throw $e;
        }
    }
}
