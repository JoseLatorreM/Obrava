<?php

namespace App\Support;

final class Units
{
    /** @var list<string> */
    public const ALLOWED = [
        'unidad',
        'par',
        'caja',
        'pack',
        'saco',
        'rollo',
        'metro',
        'litro',
        'kg',
        'balde',
        'juego',
    ];

    public static function normalize(?string $raw): string
    {
        $unit = mb_strtolower(trim((string) $raw, " .\t\n\r\0\x0B"));

        return match ($unit) {
            'unidades', 'unidad', 'u', 'u.', 'un' => 'unidad',
            'pares', 'par' => 'par',
            'cajas', 'caja' => 'caja',
            'packs', 'pack' => 'pack',
            'sacos', 'saco' => 'saco',
            'rollos', 'rollo' => 'rollo',
            'metros', 'metro', 'm' => 'metro',
            'litros', 'litro', 'l' => 'litro',
            'kilos', 'kilo', 'kg', 'kilogramo', 'kilogramos' => 'kg',
            'baldes', 'balde' => 'balde',
            'juegos', 'juego', 'set' => 'juego',
            default => in_array($unit, self::ALLOWED, true) ? $unit : 'unidad',
        };
    }
}
