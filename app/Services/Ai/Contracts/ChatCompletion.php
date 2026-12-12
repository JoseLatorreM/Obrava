<?php

namespace App\Services\Ai\Contracts;

use App\Services\Ai\Data\AiCompletion;

interface ChatCompletion
{
    /**
     * @param  list<array{role: string, content: string|list<array<string, mixed>>}>  $messages
     * @param  array{json?: bool, temperature?: float, max_tokens?: int, model?: string}  $options
     */
    public function complete(array $messages, array $options = []): AiCompletion;

    public function isConfigured(): bool;
}
