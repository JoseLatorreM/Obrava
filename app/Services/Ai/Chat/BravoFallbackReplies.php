<?php

namespace App\Services\Ai\Chat;

use App\Support\BravoVoice;

final class BravoFallbackReplies
{
    public static function forChannel(string $channel): string
    {
        return match ($channel) {
            BravoVoice::WHATSAPP => 'No alcancé a redactar bien la respuesta. ¿Me confirmas el producto y la cantidad?',
            BravoVoice::PORTAL => 'No alcancé a redactar una respuesta confiable. Reformula tu consulta o revisa el catálogo; si necesitas cotizar, usa el Cotizador.',
            default => 'No alcancé a redactar una respuesta confiable. ¿Me dices qué producto o ayuda necesitas?',
        };
    }
}
