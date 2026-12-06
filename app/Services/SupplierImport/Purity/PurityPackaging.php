<?php

namespace App\Services\SupplierImport\Purity;

/**
 * Normaliza empaques y umbrales de la lista Purity Eco.
 *
 * La planilla mezcla "unidades por caja" y "paquetes por caja" según la fila;
 * se usa el catálogo 2026 como referencia para resolver el caso de las
 * pastillas de 20 gr, cuyas columnas vienen invertidas.
 */
final class PurityPackaging
{
    /**
     * @return array{pack_factor: int, packs_per_box: int}
     */
    public function normalize(string $name, int $packUnits, int $boxUnits): array
    {
        if ($this->isSmallChlorineTablet($name)) {
            return ['pack_factor' => 5, 'packs_per_box' => 10];
        }

        $packFactor = max(1, $packUnits);

        $packsPerBox = $boxUnits >= $packFactor
            ? max(1, (int) floor($boxUnits / $packFactor))
            : max(1, $boxUnits);

        return ['pack_factor' => $packFactor, 'packs_per_box' => $packsPerBox];
    }

    /**
     * Cantidad mínima de empaques para acceder al precio mayorista.
     */
    public function wholesaleMoq(string $condition, int $packsPerBox): int
    {
        if (preg_match('/(\d+)\s*(?:cajas?|fardos?)/iu', $condition, $matches) !== 1) {
            return 1;
        }

        return max(1, (int) $matches[1] * max(1, $packsPerBox));
    }

    private function isSmallChlorineTablet(string $name): bool
    {
        return mb_stripos($name, 'PASTILLAS') !== false
            && preg_match('/\b20\s*GR/i', $name) === 1;
    }
}
