<?php

namespace App\Services\Ai\Chat;

use App\Services\Ai\Contracts\ChatCompletion;
use App\Services\Ai\Data\AiCompletion;
use Throwable;

/**
 * Ejecuta la llamada al modelo, valida la salida, reintenta una vez con
 * temperatura menor y, si sigue inválida, usa un fallback contextual.
 */
final class BravoReplyService
{
    public function __construct(
        private readonly ChatCompletion $client,
        private readonly BravoResponseGuard $guard,
    ) {}

    /**
     * @param  list<array{role: string, content: mixed}>  $messages
     * @param  array<string, mixed>  $options
     * @param  callable(string $reason): string  $fallback
     * @return array{content: string, completion: ?AiCompletion, retried: bool, fallback_reason: ?string}
     */
    public function reply(
        array $messages,
        array $options,
        string $channel,
        string $context,
        callable $fallback,
    ): array {
        $completion = $this->client->complete($messages, $options);
        $content = trim($completion->content);
        $reason = $this->guard->reason($content, $channel, $context);

        if ($reason === null) {
            return [
                'content' => $content,
                'completion' => $completion,
                'retried' => false,
                'fallback_reason' => null,
            ];
        }

        $retryOptions = $options;
        $baseTemperature = (float) ($options['temperature'] ?? 0.35);
        $retryOptions['temperature'] = max(0.15, min(0.5, $baseTemperature) - 0.2);

        try {
            $retry = $this->client->complete($this->withCorrection($messages), $retryOptions);
            $retryContent = trim($retry->content);
            $retryReason = $this->guard->reason($retryContent, $channel, $context);

            if ($retryReason === null) {
                return [
                    'content' => $retryContent,
                    'completion' => $retry,
                    'retried' => true,
                    'fallback_reason' => null,
                ];
            }

            return [
                'content' => (string) $fallback($retryReason),
                'completion' => $retry,
                'retried' => true,
                'fallback_reason' => $retryReason,
            ];
        } catch (Throwable $exception) {
            report($exception);

            return [
                'content' => (string) $fallback($reason),
                'completion' => $completion,
                'retried' => true,
                'fallback_reason' => $reason,
            ];
        }
    }

    /**
     * @param  list<array{role: string, content: mixed}>  $messages
     * @return list<array{role: string, content: mixed}>
     */
    private function withCorrection(array $messages): array
    {
        $instruction = 'CORRECCIÓN DE FORMATO: tu intento anterior fue inválido. Responde de nuevo en español de Chile, breve, sin inglés, sin artefactos ni llaves, usando solo los datos del CONTEXTO.';

        foreach ($messages as $index => $message) {
            if (($message['role'] ?? '') === 'system') {
                $messages[$index]['content'] = trim((string) ($message['content'] ?? ''))."\n\n".$instruction;

                return $messages;
            }
        }

        $messages[] = ['role' => 'system', 'content' => $instruction];

        return $messages;
    }
}
