<?php

namespace App\Support;

final class Phone
{
    /**
     * Deja solo dígitos y normaliza celulares chilenos al formato 56 9XXXXXXXX.
     */
    public static function digits(?string $raw): string
    {
        $raw = explode('@', (string) $raw)[0];
        $raw = explode(':', $raw)[0];
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) === 9 && str_starts_with($digits, '9')) {
            $digits = '56'.$digits;
        }

        return $digits;
    }

    public static function isValid(?string $raw): bool
    {
        $digits = self::digits($raw);

        return strlen($digits) >= 8 && strlen($digits) <= 20;
    }

    public static function chatId(string $raw): string
    {
        return self::digits($raw).'@c.us';
    }

    public static function forDisplay(string $raw): string
    {
        $digits = self::digits($raw);

        if (str_starts_with($digits, '56') && strlen($digits) === 11) {
            return '+56 '.substr($digits, 2, 1).' '.substr($digits, 3, 4).' '.substr($digits, 7, 4);
        }

        return '+'.$digits;
    }
}
