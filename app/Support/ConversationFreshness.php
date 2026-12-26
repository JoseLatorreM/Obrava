<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Frescura de conversaciones: una pausa larga o un saludo limpio no deben
 * arrastrar el tema de días anteriores.
 */
final class ConversationFreshness
{
    public static function gapHours(): int
    {
        return max(1, (int) config('obrava.ai.context_gap_hours', 8));
    }

    public static function cutoff(): CarbonImmutable
    {
        return CarbonImmutable::now()->subHours(self::gapHours());
    }

    public static function isStale(?CarbonInterface $lastMessageAt): bool
    {
        return $lastMessageAt !== null && $lastMessageAt->lt(self::cutoff());
    }

    public static function isGreeting(string $text): bool
    {
        $clean = trim(mb_strtolower($text));

        if ($clean === '') {
            return false;
        }

        $greeting = '(?:hola+|buenas(?:\s+(?:tardes|noches))?|buen(?:os)?\s+d[ií]as?|hey|qu[eé]\s+tal)';

        return preg_match('/^(?:'.$greeting.'[\s,!.¡¿?]*)+$/iu', $clean) === 1;
    }
}
