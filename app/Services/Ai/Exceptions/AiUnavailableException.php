<?php

namespace App\Services\Ai\Exceptions;

use RuntimeException;

class AiUnavailableException extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self('La IA no está configurada: falta MINIMAX_API_KEY u OBRAVA_AI_ENABLED.');
    }

    public static function requestFailed(int $status, string $body): self
    {
        $detail = trim(mb_substr($body, 0, 400));

        return new self("MiniMax respondió HTTP {$status}".($detail !== '' ? ": {$detail}" : '.'));
    }

    public static function invalidResponse(): self
    {
        return new self('MiniMax no devolvió una respuesta de texto válida.');
    }
}
