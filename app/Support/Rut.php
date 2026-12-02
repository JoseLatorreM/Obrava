<?php

namespace App\Support;

class Rut
{
    public static function clean(?string $rut): string
    {
        if ($rut === null) {
            return '';
        }

        return strtoupper(preg_replace('/[^0-9kK]/', '', $rut) ?? '');
    }

    public static function isValid(?string $rut): bool
    {
        $clean = self::clean($rut);

        if (strlen($clean) < 2 || strlen($clean) > 9) {
            return false;
        }

        $body = substr($clean, 0, -1);
        $dv = substr($clean, -1);

        if (! ctype_digit($body) || (int) $body < 100000) {
            return false;
        }

        return self::computeDv($body) === $dv;
    }

    public static function format(?string $rut): string
    {
        $clean = self::clean($rut);

        if (strlen($clean) < 2) {
            return $clean;
        }

        $body = substr($clean, 0, -1);
        $dv = substr($clean, -1);

        return number_format((int) $body, 0, '', '.').'-'.$dv;
    }

    private static function computeDv(string $body): string
    {
        $sum = 0;
        $multiplier = 2;

        for ($i = strlen($body) - 1; $i >= 0; $i--) {
            $sum += ((int) $body[$i]) * $multiplier;
            $multiplier = $multiplier === 7 ? 2 : $multiplier + 1;
        }

        $remainder = 11 - ($sum % 11);

        return match ($remainder) {
            11 => '0',
            10 => 'K',
            default => (string) $remainder,
        };
    }
}
