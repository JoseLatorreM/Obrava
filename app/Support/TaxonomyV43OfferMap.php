<?php

namespace App\Support;

/**
 * Mapa curado entre la categoría comercial que informa el proveedor
 * (`supplier_offers.category_name`) y un nodo V4.3.
 *
 * Solo incluye categorías inequívocas. Las categorías genéricas o de marca
 * (`ACCESORIOS`, `OFERTAS`, `Ronix`, `Force`, etc.) quedan fuera a propósito
 * para que la recuperación las envíe a revisión en vez de forzar una familia.
 */
final class TaxonomyV43OfferMap
{
    /**
     * Clave: categoría normalizada con SearchText. Valor: código de nodo V4.3.
     *
     * @var array<string, string>
     */
    private const MAP = [
        // Catálogo general.
        'roscado' => 'D54-F04',
        'automotrices' => 'D53',
        'piedras' => 'D05-F06',
        'adhesivos' => 'D26',
        'gratas' => 'D05-F05',
        'niveles' => 'D31-F12',
        'serruchos' => 'D01-F06',
        'enchufes' => 'D28-F04',
        'gatas' => 'D49-F02',
        'reglas' => 'D31-F11',
        'empaquetadura' => 'D18-F08',
        'lamparas' => 'D29-F06',
        'cargadores' => 'D02-F06',
        'anticorrosivos' => 'D25-F02',
        'fresadoras' => 'D02-F10',
        'transpaletas' => 'D16-F03',
        'cinceles' => 'D01-F15',
        'esponjas y fibras' => 'D34-F04',
        'linternas' => 'D29-F06',
        'pistolas de calor' => 'D02-F09',
        'interruptores' => 'D28-F04',
        'diamantados' => 'D05-F08',
        'cizallas' => 'D01-F17',
        'banda' => 'D05-F04',
        'patrones' => 'D31-F13',
        'sopladores' => 'D02-F09',
        'diluyentes' => 'D25-F05',
        'camillas' => 'D13-F05',
        'pulidoras' => 'D02-F05',
        'micrometros' => 'D31-F09',
        'pies de metro' => 'D31-F01',
        'desengrasantes' => 'D34-F08',
        'desmontadoras' => 'D49-F04',
        'multiproposito' => 'D04-F08',
        'camaras inspeccion' => 'D42-F01',
        'dispensadores' => 'D34-F03',
        'piscina' => 'D46-F07',

        // Categorías que la propuesta anterior no resolvía.
        'bimetal' => 'D04-F04',
        'escobillas' => 'D05-F05',
        'cajas plasticas' => 'D35-F08',
        'tratamiento de aire' => 'D20-F05',
        'multitester' => 'D31-F02',
        'amperimetros' => 'D31-F02',
        'formones gubias' => 'D01',
        'mochilas y bolsos' => 'D35-F08',
        'verificadores interior' => 'D31-F13',
        'curvadoras' => 'D54-F03',
        'hidrolavadoras' => 'D15-F06',
        'carretillas' => 'D35-F06',
        'calibres de espesores' => 'D31-F14',
        'knock out' => 'D01-F15',
        'soportes y magneticos' => 'D31-F10',
        'ranurado' => 'D54',
        'analizadores' => 'D31-F02',
        'aspiradoras' => 'D15-F06',
        'ceras y pulidores' => 'D05-F07',
        'telemetros laser' => 'D31-F06',
        'termometros' => 'D31-F04',
        'reloj palpador' => 'D31-F10',
        'multiplicadores de torque' => 'D31-F07',
        'escalas lineales' => 'D31-F11',
        'rugosimetros' => 'D31-F14',
        'elevadores de vehiculos' => 'D49-F01',
        'motobombas' => 'D15-F01',
        'cuchillos cartoneros' => 'D01-F06',
        'separador flanjes' => 'D01-F14',
        'compactadora' => 'D14-F03',
        'alisadora pavimento' => 'D14-F05',
        'engrasadoras' => 'D21-F04',
        'huaipe mecanico y blanco' => 'D34-F04',
        'panos y toallas' => 'D34-F02',
        'higiene y toallitas' => 'D34-F11',
        'verificador torque' => 'D31-F07',
        'busca polos' => 'D31-F02',
        'diamantada' => 'D05-F08',
    ];

    /**
     * Devuelve el código V4.3 propuesto para una categoría de oferta.
     */
    public static function resolve(string $categoryName): ?string
    {
        $key = SearchText::normalize($categoryName);

        return self::MAP[$key] ?? null;
    }
}
