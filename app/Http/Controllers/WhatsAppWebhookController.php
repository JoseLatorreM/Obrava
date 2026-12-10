<?php

namespace App\Http\Controllers;

use App\Jobs\HandleWhatsAppMessage;
use App\Models\WebhookEvent;
use App\Services\WhatsApp\WhatsAppSignatureVerifier;
use App\Support\Phone;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Webhook de OpenWA para mensajes entrantes de WhatsApp.
 *
 * Verifica la firma HMAC del cuerpo crudo, ignora grupos, mensajes propios y
 * eventos que no sean message.received, deduplica y encola la respuesta.
 */
class WhatsAppWebhookController extends Controller
{
    public function __invoke(Request $request, WhatsAppSignatureVerifier $verifier): JsonResponse
    {
        abort_unless(config('obrava.whatsapp.enabled', false), 404);

        $rawBody = (string) $request->getContent();

        if (! $verifier->verify($rawBody, $request->header('X-OpenWA-Signature'))) {
            return response()->json(['error' => 'Firma inválida.'], 401);
        }

        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            return response()->json(['error' => 'Payload inválido.'], 400);
        }

        return $this->handlePayload($payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function handlePayload(array $payload): JsonResponse
    {
        $data = $payload['data'] ?? null;

        Log::warning('openwa.webhook.meta', [
            'event' => $payload['event'] ?? null,
            'session' => $payload['sessionId'] ?? null,
            'chatId' => is_array($data) ? ($data['chatId'] ?? null) : null,
            'from' => is_array($data) ? ($data['from'] ?? null) : null,
            'type' => is_array($data) ? ($data['type'] ?? null) : null,
            'fromMe' => is_array($data) ? ($data['fromMe'] ?? null) : null,
            'isGroup' => is_array($data) ? ($data['isGroup'] ?? null) : null,
            'mediaMimetype' => is_array($data) ? data_get($data, 'media.mimetype') : null,
            'mediaSize' => is_array($data) ? data_get($data, 'media.sizeBytes') : null,
            'mediaOmitted' => is_array($data) ? data_get($data, 'media.omitted') : null,
            'idempotencyKey' => $payload['idempotencyKey'] ?? null,
        ]);

        if (($payload['event'] ?? '') !== 'message.received') {
            return response()->json(['status' => 'ignored', 'reason' => 'event']);
        }

        if ((string) ($payload['sessionId'] ?? '') !== (string) config('obrava.whatsapp.openwa.session_id')) {
            return response()->json(['status' => 'ignored', 'reason' => 'session']);
        }

        $data = $payload['data'] ?? null;

        if (! is_array($data)) {
            return response()->json(['error' => 'Mensaje inválido.'], 400);
        }

        if (($data['fromMe'] ?? false) === true || ($data['isGroup'] ?? false) === true) {
            return response()->json(['status' => 'ignored', 'reason' => 'direction']);
        }

        $chatId = (string) ($data['chatId'] ?? $data['from'] ?? '');

        if (preg_match('/@(c\.us|s\.whatsapp\.net|lid)$/', $chatId) !== 1) {
            return response()->json(['status' => 'ignored', 'reason' => 'chat']);
        }

        $phone = Phone::digits(strstr($chatId, '@', true) ?: $chatId);

        if (! Phone::isValid($phone)) {
            return response()->json(['status' => 'ignored', 'reason' => 'phone']);
        }

        $eventId = (string) ($payload['idempotencyKey'] ?? '');

        if ($eventId === '') {
            return response()->json(['error' => 'Falta idempotencyKey.'], 400);
        }

        // El idempotencyKey de OpenWA supera el largo de webhook_events.event_id;
        // se guarda un hash estable para deduplicar sin truncar.
        $eventKey = hash('sha256', $eventId);

        if (WebhookEvent::where('provider', 'openwa')->where('event_id', $eventKey)->exists()) {
            return response()->json(['status' => 'ok', 'duplicate' => true]);
        }

        try {
            $record = WebhookEvent::create([
                'provider' => 'openwa',
                'event_id' => $eventKey,
                'signature_valid' => true,
                'payload_hash' => hash('sha256', json_encode($payload) ?: $eventId),
                'status' => 'processing',
            ]);
        } catch (QueryException) {
            return response()->json(['status' => 'ok', 'duplicate' => true]);
        }

        try {
            $media = is_array($data['media'] ?? null) ? $data['media'] : [];
            $mediaMimetype = isset($media['mimetype']) && is_string($media['mimetype'])
                ? mb_substr($media['mimetype'], 0, 80)
                : null;
            $mediaSizeBytes = isset($media['sizeBytes']) && is_numeric($media['sizeBytes'])
                ? (int) $media['sizeBytes']
                : null;

            HandleWhatsAppMessage::dispatch(
                phone: $phone,
                chatId: $chatId,
                body: trim((string) ($data['body'] ?? '')),
                type: (string) ($data['type'] ?? 'text'),
                messageId: isset($data['id']) ? (string) $data['id'] : null,
                contactName: $this->contactName($data),
                eventId: $record->id,
                mediaMimetype: $mediaMimetype,
                mediaSizeBytes: $mediaSizeBytes,
            );
        } catch (Throwable $exception) {
            $record->delete();
            report($exception);

            return response()->json(['error' => 'No se pudo encolar el mensaje.'], 500);
        }

        return response()->json(['status' => 'ok', 'duplicate' => false]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function contactName(array $data): ?string
    {
        $name = $data['pushName'] ?? $data['contact']['name'] ?? $data['contact']['pushName'] ?? null;

        return is_string($name) && trim($name) !== '' ? mb_substr(trim($name), 0, 120) : null;
    }
}
