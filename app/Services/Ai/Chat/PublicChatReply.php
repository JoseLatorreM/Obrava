<?php

namespace App\Services\Ai\Chat;

/**
 * Respuesta de BRAVO para el chat público: texto más los productos que
 * menciona, para que la interfaz pueda mostrarlos como tarjetas navegables.
 */
final readonly class PublicChatReply
{
    /**
     * @param  list<int>  $productIds
     */
    public function __construct(
        public string $content,
        public array $productIds = [],
        public string $query = '',
    ) {}
}
