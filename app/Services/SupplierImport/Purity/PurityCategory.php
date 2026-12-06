<?php

namespace App\Services\SupplierImport\Purity;

/**
 * Clasifica los SKU de Purity Eco en las categorías del catálogo maestro.
 */
final class PurityCategory
{
    public function forName(string $name): string
    {
        $name = mb_strtoupper($name);

        return match (true) {
            str_contains($name, 'GUANTE') => 'Guantes',
            str_contains($name, 'TOALLITA'), str_contains($name, 'BEBE'), str_contains($name, 'ADULTO') => 'Higiene y toallitas',
            str_contains($name, 'CLORO'), str_contains($name, 'PISCINA') => 'Piscina',
            // "PAÑO ESPONJA" es una esponja; el resto de paños va a su propia categoría.
            str_contains($name, 'PAÑO ESPONJA') => 'Esponjas y fibras',
            str_contains($name, 'PAÑO'), str_contains($name, 'TOALLA') => 'Paños y toallas',
            str_contains($name, 'ESPONJA'), str_contains($name, 'FIBRA'), str_contains($name, 'ESPIRAL') => 'Esponjas y fibras',
            str_contains($name, 'TRAPERO'), str_contains($name, 'MOPA') => 'Traperos y mopas',
            str_contains($name, 'ESCOBILL'), str_contains($name, 'ESCOBA'), str_contains($name, 'PALA') => 'Escobillones y palas',
            str_contains($name, 'BOLSA') => 'Bolsas de basura',
            str_contains($name, 'LIMPIA'), str_contains($name, 'ANTIGRASA'),
            str_contains($name, 'LUSTRAMUEBLES'), str_contains($name, 'ABRILLANTADOR') => 'Líquidos de limpieza',
            default => 'Aseo y limpieza',
        };
    }
}
