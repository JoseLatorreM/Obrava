<?php

namespace App\Services\Ai;

use App\Services\Ai\Contracts\ChatCompletion;
use App\Services\Ai\Data\AiCompletion;
use App\Services\Ai\Exceptions\AiUnavailableException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Cliente MiniMax (API compatible con OpenAI).
 *
 * @see https://platform.minimax.io/docs/api-reference/text-chat-openai
 */
final class MinimaxChatCompletion implements ChatCompletion
{
    public function isConfigured(): bool
    {
        return (bool) config('obrava.ai.enabled')
            && filled(config('obrava.ai.minimax.api_key'));
    }

    public function complete(array $messages, array $options = []): AiCompletion
    {
        if (! $this->isConfigured()) {
            throw AiUnavailableException::notConfigured();
        }

        $jsonMode = (bool) ($options['json'] ?? false);
        $payload = $this->payload($messages, $options, $jsonMode);
        $startedAt = hrtime(true);

        $response = $this->send($payload);

        // MiniMax no garantiza response_format en todos sus modelos.
        // Si lo rechaza, se reintenta una vez sin modo JSON y se parsea igual.
        if ($jsonMode && in_array($response->status(), [400, 422], true)) {
            unset($payload['response_format']);
            $response = $this->send($payload);
        }

        if ($response->failed()) {
            throw AiUnavailableException::requestFailed($response->status(), $response->body());
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw AiUnavailableException::invalidResponse();
        }

        $content = data_get($data, 'choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw AiUnavailableException::invalidResponse();
        }

        $content = trim((string) preg_replace('/<think>.*?<\/think>/s', '', $content));
        $reasoning = data_get($data, 'choices.0.message.reasoning_content');
        $usage = is_array($data['usage'] ?? null) ? $data['usage'] : [];

        return new AiCompletion(
            content: $content,
            reasoning: is_string($reasoning) ? $reasoning : null,
            usage: $usage,
            model: (string) ($data['model'] ?? config('obrava.ai.minimax.model')),
            latencyMs: (int) round((hrtime(true) - $startedAt) / 1_000_000),
        );
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function payload(array $messages, array $options, bool $jsonMode): array
    {
        $model = trim((string) ($options['model'] ?? ''));

        $payload = [
            'model' => $model !== '' ? $model : (string) config('obrava.ai.minimax.model', 'MiniMax-M3.1-Flash'),
            'messages' => $messages,
            'reasoning_effort' => (string) config('obrava.ai.minimax.reasoning_effort', 'low'),
            'max_completion_tokens' => (int) ($options['max_tokens'] ?? config('obrava.ai.minimax.max_tokens', 8192)),
            'temperature' => (float) ($options['temperature'] ?? 0.2),
        ];

        if ($jsonMode) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(array $payload): Response
    {
        $baseUrl = rtrim((string) config('obrava.ai.minimax.base_url', 'https://api.minimax.io/v1'), '/');
        $timeout = (int) config('obrava.ai.timeout_seconds', 45);

        try {
            return Http::baseUrl($baseUrl)
                ->withToken((string) config('obrava.ai.minimax.api_key'))
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout($timeout)
                ->retry(2, 500, null, false)
                ->post($baseUrl.'/chat/completions', $payload);
        } catch (Throwable $e) {
            throw new AiUnavailableException('No fue posible conectar con MiniMax: '.$e->getMessage(), 0, $e);
        }
    }
}
