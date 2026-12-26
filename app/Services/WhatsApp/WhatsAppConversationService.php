<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use App\Support\ConversationFreshness;
use Carbon\CarbonImmutable;

final class WhatsAppConversationService
{
    public function findOrCreate(string $phone, string $chatId, ?string $contactName = null): WhatsAppConversation
    {
        $conversation = WhatsAppConversation::firstOrCreate(
            ['phone' => $phone],
            [
                'chat_id' => $chatId,
                'contact_name' => $contactName,
                'state' => 'idle',
            ],
        );

        if ($contactName !== null && $contactName !== '' && $contactName !== $conversation->contact_name) {
            $conversation->contact_name = $contactName;
        }

        if ($chatId !== '' && $chatId !== $conversation->chat_id) {
            $conversation->chat_id = $chatId;
        }

        $conversation->last_message_at = now();
        $conversation->save();

        return $conversation;
    }

    public function wasStale(string $phone): bool
    {
        $last = WhatsAppConversation::query()->where('phone', $phone)->value('last_message_at');

        return $last !== null && ConversationFreshness::isStale(CarbonImmutable::parse((string) $last));
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function recordInbound(WhatsAppConversation $conversation, string $body, ?string $messageId = null, array $meta = []): WhatsAppMessage
    {
        return $conversation->messages()->create([
            'direction' => WhatsAppMessage::DIRECTION_INBOUND,
            'body' => $body,
            'wa_message_id' => $messageId,
            'meta' => $meta !== [] ? $meta : null,
        ]);
    }

    public function recordOutbound(WhatsAppConversation $conversation, string $body): WhatsAppMessage
    {
        return $conversation->messages()->create([
            'direction' => WhatsAppMessage::DIRECTION_OUTBOUND,
            'body' => $body,
        ]);
    }

    /**
     * Historial previo al mensaje entrante actual, en formato Chat Completion.
     * Solo incluye mensajes recientes; una pausa larga reinicia el hilo.
     *
     * @return list<array{role: string, content: string, at: string}>
     */
    public function history(WhatsAppConversation $conversation, ?int $limit = null): array
    {
        $limit = max(2, $limit ?? (int) config('obrava.whatsapp.history', 12));

        return $conversation->messages()
            ->where('created_at', '>=', ConversationFreshness::cutoff())
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->map(fn (WhatsAppMessage $message): array => [
                'role' => $message->direction === WhatsAppMessage::DIRECTION_INBOUND ? 'user' : 'assistant',
                'content' => mb_substr((string) $message->body, 0, 1500),
                'at' => (string) ($message->created_at?->toIso8601String() ?? ''),
            ])
            ->values()
            ->all();
    }
}
