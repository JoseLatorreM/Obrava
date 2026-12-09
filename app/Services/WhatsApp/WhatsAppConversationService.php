<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;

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
     *
     * @return list<array{role: string, content: string}>
     */
    public function history(WhatsAppConversation $conversation, ?int $limit = null): array
    {
        $limit = max(2, $limit ?? (int) config('obrava.whatsapp.history', 12));

        return $conversation->messages()
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->map(fn (WhatsAppMessage $message): array => [
                'role' => $message->direction === WhatsAppMessage::DIRECTION_INBOUND ? 'user' : 'assistant',
                'content' => mb_substr((string) $message->body, 0, 1500),
            ])
            ->values()
            ->all();
    }
}
