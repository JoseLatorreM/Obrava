<?php

namespace App\Services\SupplierImport\Tooltek;

use Illuminate\Support\Str;

/**
 * Normaliza las presentaciones de la planilla Tooltek.
 *
 * El precio de la planilla es por presentación, no por unidad base: un
 * "Envase de 50 un." es una unidad de venta con 50 unidades contenidas.
 */
final class TooltekPresentation
{
    /**
     * @return array{unit: string, pack_factor: int}|null
     */
    public static function parse(string $presentation): ?array
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', $presentation));

        if ($value === '') {
            return null;
        }

        if (preg_match('/^unidad$/iu', $value) === 1) {
            return ['unit' => 'unidad', 'pack_factor' => 1];
        }

        if (preg_match('/^envase\s+de\s+(\d+)\s+un\.?$/iu', $value, $matches) === 1) {
            return ['unit' => 'envase', 'pack_factor' => max(1, (int) $matches[1])];
        }

        if (preg_match('/^bl[ií]ster\s+de\s+(\d+)\s+un\.?$/iu', $value, $matches) === 1) {
            return ['unit' => 'blíster', 'pack_factor' => max(1, (int) $matches[1])];
        }

        if (preg_match('/^set$/iu', $value) === 1) {
            return ['unit' => 'set', 'pack_factor' => 1];
        }

        if (preg_match('/^kit$/iu', $value) === 1) {
            return ['unit' => 'kit', 'pack_factor' => 1];
        }

        if (preg_match('/^m[aá]ster\s+de\s+\d+(?:[.,]\d+)?\s*kg\.?$/iu', $value) === 1) {
            return ['unit' => 'máster', 'pack_factor' => 1];
        }

        return null;
    }

    /**
     * Clave estable para cruzar presentaciones entre planilla y productos.
     */
    public static function key(string $value): string
    {
        $normalized = Str::ascii(mb_strtolower(trim($value)));
        $normalized = (string) preg_replace('/\s+/u', ' ', $normalized);
        $normalized = trim($normalized);

        return rtrim($normalized, '.');
    }
}
