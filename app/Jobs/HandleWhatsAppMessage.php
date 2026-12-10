<?php

namespace App\Jobs;

use App\Models\WebhookEvent;
use App\Services\WhatsApp\WhatsAppInboundService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class HandleWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    /**
     * Sin reintentos: el envío a OpenWA ya reintenta con Idempotency-Key y
     * reprocesar el mensaje duplicaría la conversación.
     */
    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(
        public readonly string $phone,
        public readonly string $chatId,
        public readonly string $body,
        public readonly string $type,
        public readonly ?string $messageId,
        public readonly ?string $contactName,
        public readonly int $eventId,
        public readonly ?string $mediaMimetype = null,
        public readonly ?int $mediaSizeBytes = null,
    ) {}

    public function handle(WhatsAppInboundService $inbound): void
    {
        try {
            $inbound->handle(
                phone: $this->phone,
                chatId: $this->chatId,
                body: $this->body,
                type: $this->type,
                messageId: $this->messageId,
                contactName: $this->contactName,
                mediaMimetype: $this->mediaMimetype,
                mediaSizeBytes: $this->mediaSizeBytes,
            );

            $this->mark('processed');
        } catch (Throwable $exception) {
            $this->mark('failed', $exception->getMessage());
            report($exception);
        }
    }

    private function mark(string $status, ?string $error = null): void
    {
        $event = WebhookEvent::find($this->eventId);

        if ($event === null) {
            return;
        }

        $event->update([
            'status' => $status,
            'processed_at' => $status === 'processed' ? now() : null,
            'error_message' => $error !== null ? mb_substr($error, 0, 500) : null,
        ]);
    }
}
