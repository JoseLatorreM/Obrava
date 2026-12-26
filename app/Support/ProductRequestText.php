<?php

namespace App\Support;

/**
 * Detecta si un texto de conversación contiene un producto real y no
 * solamente cantidades, unidades, pesos o medidas sueltas.
 */
final class ProductRequestText
{
    private const QUANTITY_OR_UNIT_PATTERN = '/\b(?:\d{1,5}(?:[.,]\d{1,3})?\s*(?:x\s*)?)?(?:unidades?|unid\.?|u\.?|pares?|cajas?|packs?|sacos?|rollos?|kits?|baldes?|juegos?|metros?|mts?|cent[ií]metros?|cm|mm|mil[ií]metros?|litros?|lt?s?|kilos?|kg|toneladas?|gramos?|gr?|galones?|pulgadas?|pulg\.?|pzas?|piezas?)\b|\b\d+(?:[.,]\d+)?(?:[\/x]\d+(?:[.,]\d+)?)?\b/iu';

    /** @var list<string> */
    private const EXTRA_SKIP = [
        'tonelada', 'toneladas', 'gramo', 'gramos', 'kilo', 'kilos',
        'kilogramo', 'kilogramos', 'centimetro', 'centimetros', 'milimetro',
        'milimetros', 'pulgada', 'pulgadas', 'galon', 'galones', 'litro',
        'litros', 'metro', 'metros', 'unidad', 'unidades', 'par', 'pares',
        'caja', 'cajas', 'pack', 'packs', 'saco', 'sacos', 'rollo', 'rollos',
        'kit', 'kits', 'balde', 'baldes', 'juego', 'juegos', 'hora', 'horas',
        'dia', 'dias', 'semana', 'semanas', 'mes', 'meses', 'enviar',
        'enviame', 'enviarme', 'mandar', 'mandame', 'mandarme', 'aqui',
        'aca', 'ahora', 'preparar', 'preparame', 'generar', 'generame',
        'armar', 'armame', 'listado', 'lista', 'producto', 'productos',
        'item', 'items', 'saber', 'estan', 'esta', 'ubicados', 'ubicacion',
        'direccion', 'telefono', 'correo', 'horario', 'atienden', 'venden',
        'tienen', 'cotizacion', 'cotizar', 'cotizame', 'cotiza', 'favor',
        'porfa', 'gracias', 'hola', 'buenas', 'buenos', 'tardes', 'noches',
        'pdf', 'documento', 'archivo',
    ];

    /**
     * @return list<string>
     */
    public static function meaningfulTokens(string $text, int $limit = 8): array
    {
        $normalized = SearchText::normalize($text);
        $stripped = (string) preg_replace(self::QUANTITY_OR_UNIT_PATTERN, ' ', $normalized);
        $groups = SearchText::tokenGroups($stripped, $limit * 2);
        $tokens = [];

        foreach ($groups as $group) {
            $token = (string) ($group['token'] ?? '');

            if ($token === ''
                || in_array($token, self::EXTRA_SKIP, true)
                || preg_match('/^\d+$/', $token) === 1) {
                continue;
            }

            $tokens[] = $token;

            if (count($tokens) >= $limit) {
                break;
            }
        }

        return $tokens;
    }

    public static function hasProductTokens(string $text): bool
    {
        return self::meaningfulTokens($text) !== [];
    }
}
