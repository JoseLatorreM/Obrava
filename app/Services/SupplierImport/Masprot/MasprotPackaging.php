<?php

namespace App\Services\SupplierImport\Masprot;

/**
 * Unidades por caja según "Embalajes Masprot Junio 2026".
 * El nombre se normaliza sin espacios, puntos ni guiones para comparar.
 */
final class MasprotPackaging
{
    /**
     * @var list<array{pattern: string, units: int}>
     */
    private const RULES = [
        ['pattern' => 'MGVMHE500', 'units' => 33],
        ['pattern' => 'MGAMHE500', 'units' => 33],
        ['pattern' => 'MGVMHE2', 'units' => 45],
        ['pattern' => 'MVOMHE2', 'units' => 45],
        ['pattern' => 'ARNESFASTTRACK', 'units' => 150],
        ['pattern' => 'FASTTRACK', 'units' => 150],
        ['pattern' => 'ARNESPLASTICO', 'units' => 120],
        ['pattern' => 'LUMINERALA', 'units' => 16],
        ['pattern' => 'LUMINER', 'units' => 20],
        ['pattern' => 'MPC231', 'units' => 12],
        ['pattern' => 'MPC221', 'units' => 40],
        ['pattern' => 'FULLFACEM8500', 'units' => 4],
        ['pattern' => 'M8500', 'units' => 4],
        ['pattern' => 'M850', 'units' => 36],
        ['pattern' => 'M500', 'units' => 30],
        ['pattern' => 'M12', 'units' => 30],
        ['pattern' => 'M22', 'units' => 30],
        ['pattern' => 'MHE1P', 'units' => 45],
        ['pattern' => 'MHE1B', 'units' => 75],
        ['pattern' => 'MHE1A', 'units' => 60],
        ['pattern' => 'MGV1A', 'units' => 60],
        ['pattern' => 'MVO1A', 'units' => 60],
        ['pattern' => 'MGV1P', 'units' => 45],
        ['pattern' => 'MGA1P', 'units' => 45],
        ['pattern' => 'MVO1P', 'units' => 45],
        ['pattern' => 'MAG1P', 'units' => 45],
        ['pattern' => 'MGV2', 'units' => 75],
        ['pattern' => 'MVO2', 'units' => 75],
        ['pattern' => 'MHE2', 'units' => 75],
        ['pattern' => 'MGV500', 'units' => 45],
        ['pattern' => 'MGA500', 'units' => 45],
        ['pattern' => 'MVO500', 'units' => 45],
        ['pattern' => 'MAG500', 'units' => 45],
        ['pattern' => 'MHE500', 'units' => 75],
        ['pattern' => 'M400', 'units' => 40],
        ['pattern' => 'M600', 'units' => 10],
        ['pattern' => 'MPA101C', 'units' => 30],
        ['pattern' => 'MPA101', 'units' => 27],
        ['pattern' => 'MPA103C', 'units' => 25],
        ['pattern' => 'MPA103', 'units' => 25],
        ['pattern' => 'MPA105C', 'units' => 40],
        ['pattern' => 'MPA105', 'units' => 40],
        ['pattern' => 'VISERA', 'units' => 30],
        ['pattern' => 'VF400', 'units' => 100],
    ];

    public function unitsFor(string $name): int
    {
        $name = (string) preg_replace('/[^A-Z0-9]/', '', mb_strtoupper($name));

        foreach (self::RULES as $rule) {
            if (str_contains($name, $rule['pattern'])) {
                return $rule['units'];
            }
        }

        return 1;
    }
}
