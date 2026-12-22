<?php

namespace App\Support;

/**
 * Decide si un atributo de producto puede mostrarse en la ficha pública.
 *
 * Los importadores de proveedores guardan datos de abastecimiento (stock por
 * sucursal, estado comercial, URL de origen, costos) en la misma tabla que las
 * especificaciones técnicas. Esta lista central actúa como segunda barrera:
 * aunque un importador futuro olvide marcar `is_public = false`, el atributo
 * no se publica.
 */
final class ProductAttributeVisibility
{
    /**
     * Nombres internos conocidos de los importadores actuales.
     *
     * @var list<string>
     */
    private const INTERNAL_NAMES = [
        'Categorías Villar',
        'Categoría Purity',
        'Estado comercial Villar',
        'Stock Enea',
        'Stock Alameda',
        'URL Villar',
        'Ficha Villar',
        'Ficha SEGMA',
        'Clasificación SEGMA',
        'Precio detalle neto',
        'Precio mayorista neto',
        'Observación Purity',
        'Estado de carga Tooltek',
        'Estado de precio Tooltek',
        'Estado de imagen Tooltek',
        'Validación SKU PDF Tooltek',
        'Referencia catálogo Tooltek',
        'QR serie Tooltek',
    ];

    /**
     * Patrones de nombre que siempre corresponden a datos internos.
     *
     * @var list<string>
     */
    private const INTERNAL_NAME_PATTERNS = [
        '/^URL\b/iu',
        '/^Stock\b/iu',
        '/^Estado comercial\b/iu',
        '/^Precio\b.*\bneto\b/iu',
    ];

    /**
     * Valores que delatan un dato de abastecimiento aunque el nombre parezca
     * una especificación normal.
     *
     * @var list<string>
     */
    private const INTERNAL_VALUE_PATTERNS = [
        '/VALIDAR\s+COSTO/iu',
        '/ohigginsherramientas\.cl/iu',
        '/\bStock\s+(Enea|Alameda)\b/iu',
    ];

    public static function isPublic(string $name, ?string $value = null): bool
    {
        $name = trim($name);

        if ($name === '') {
            return false;
        }

        foreach (self::INTERNAL_NAMES as $internalName) {
            if (mb_strtolower($name) === mb_strtolower($internalName)) {
                return false;
            }
        }

        foreach (self::INTERNAL_NAME_PATTERNS as $pattern) {
            if (preg_match($pattern, $name) === 1) {
                return false;
            }
        }

        if ($value !== null) {
            foreach (self::INTERNAL_VALUE_PATTERNS as $pattern) {
                if (preg_match($pattern, $value) === 1) {
                    return false;
                }
            }
        }

        return true;
    }
}
