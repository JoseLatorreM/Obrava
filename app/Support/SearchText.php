<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Normaliza texto de búsqueda: separa frases en palabras, elimina muletillas,
 * genera variantes (plural, género, acentos y sinónimos) y limpia descripciones
 * que vienen con HTML/CSS de las fichas de proveedor.
 */
final class SearchText
{
    private const MAX_TOKENS = 8;

    private const SKU_PATTERN = '/\b[A-Za-z]{1,6}[-_\/]?\d{2,8}\b/u';

    /**
     * Códigos puramente numéricos con separador, típicos de proveedores
     * ("2785-20", "10-24", "1/2-13").
     */
    private const NUMERIC_CODE_PATTERN = '/\b\d{2,}(?:[-_\/]\d{1,4})+\b/u';

    private const FRACTION_PATTERN = '/\b\d{1,2}\s*\/\s*\d{1,2}\b/u';

    /**
     * Muletillas y palabras de relleno que no aportan al catálogo.
     *
     * @var list<string>
     */
    private const STOPWORDS = [
        'de', 'la', 'el', 'los', 'las', 'un', 'una', 'unos', 'unas', 'para', 'por',
        'con', 'sin', 'y', 'o', 'e', 'en', 'del', 'al', 'que', 'como', 'cual', 'cuales',
        'necesito', 'necesitamos', 'necesitas', 'quiero', 'queremos', 'quiere', 'ocupo',
        'buscar', 'busco', 'busca', 'buscando', 'cotizar', 'cotizacion', 'cotización',
        'precio', 'precios', 'valor', 'valores', 'cuanto', 'cuánto', 'cuesta', 'tarifa',
        'me', 'mi', 'mis', 'empresa', 'favor', 'porfa', 'tiene', 'tienes', 'tienen',
        'hay', 'algo', 'donde', 'dónde', 'hola', 'gracias', 'buenas', 'buenos', 'dias',
        'días', 'tardes', 'noches', 'estoy', 'estas', 'está', 'estamos', 'puedes',
        'podrias', 'podrías', 'mostrarme', 'mostrar', 'dame', 'todos', 'todas', 'otro',
        'otros', 'otra', 'otras', 'tipos', 'tipo', 'lista', 'mas', 'más', 'opciones',
        'opcion', 'opción', 'versiones', 'version', 'versión', 'modelo', 'modelos',
        'marca', 'marcas', 'unidad', 'unidades', 'pares', 'par', 'cajas', 'caja',
        'packs', 'pack', 'sacos', 'saco', 'rollos', 'rollo', 'metros', 'metro',
        'litros', 'litro', 'kilos', 'kilo', 'kg', 'baldes', 'balde', 'juegos', 'juego',
        'talla', 'tallas', 'medida', 'medidas', 'trabajo', 'trabajos', 'trabajador', 'obra', 'obras', 'faena', 'faenas', 'proyecto', 'proyectos',
        'trabajadores', 'personal', 'comprar', 'compra', 'compro', 'venta', 'ayuda',
        'quieres', 'sirve', 'sirven', 'gustaria', 'gustaría', 'mil', 'dar',
        'darme', 'muestra', 'muestrame', 'ver', 'sale', 'salen', 'saldria',
        'saldría', 'esos', 'esas', 'este', 'esto', 'estos', 'ese', 'esa', 'eso',
        'aquel', 'aquella', 'dale', 'perfecto',
        'recomiendas', 'recomendar', 'recomiendame', 'barato', 'barata', 'economico',
        'económico', 'diferencia', 'diferencias', 'sabes', 'quisiera', 'necesitaria',
        'necesitaría', 'podriamos', 'podríamos',
        'hello', 'need', 'needs', 'want', 'looking', 'please', 'the', 'and', 'or',
        'with', 'for', 'you', 'we', 'i', 'a', 'an', 'help', 'my', 'our', 'your',
        'can', 'could', 'would', 'have', 'has', 'do', 'does', 'me', 'us',
    ];

    /**
     * Sinónimos y abreviaturas frecuentes del catálogo industrial.
     *
     * @var array<string, list<string>>
     */
    private const SYNONYMS = [
        'mascarilla' => ['mascara', 'respirador'],
        'mascara' => ['mascarilla', 'respirador'],
        'respirador' => ['mascara', 'mascarilla'],
        'mascarillas' => ['mascara', 'respirador'],
        'manos' => ['guante'],
        'mano' => ['guante'],
        'proteger' => ['proteccion', 'protector'],
        'proteccion' => ['prot', 'protector'],
        'protecciones' => ['prot', 'protector'],
        'protector' => ['proteccion', 'prot'],
        'prot' => ['proteccion', 'protector'],
        'toallita' => ['toalla'],
        'toalla' => ['toallita'],
        'auditiva' => ['auditivo'],
        'auditivo' => ['auditiva'],
        'bolsas' => ['bolsa'],
        'bolsa' => ['bolsas'],
        'pernos' => ['perno'],
        'perno' => ['pernos'],
        'tornillos' => ['tornillo'],
        'tornillo' => ['tornillos'],
        'cascos' => ['casco'],
        'casco' => ['cascos'],
        'arneses' => ['arnes'],
        'arnes' => ['arneses'],
        'guantes' => ['guante'],
        'guante' => ['guantes'],
        'destornillador' => ['desarmador'],
        'desarmador' => ['destornillador'],
        'esmeril' => ['amoladora', 'pulidora'],
        'amoladora' => ['esmeril'],
        'pulidora' => ['esmeril'],
        'huincha' => ['cinta'],
        'cinta' => ['huincha'],
        'mopa' => ['trapero'],
        'trapero' => ['mopa'],
        'escobillon' => ['escoba'],
        'escoba' => ['escobillon'],
        'lente' => ['lentes'],
        'lentes' => ['lente'],
        'taladro' => ['perforadora', 'rotomartillo'],
        'perforadora' => ['taladro', 'rotomartillo'],
        'rotomartillo' => ['taladro', 'perforadora'],
        'atornillador' => ['destornillador', 'desarmador'],
        'helmet' => ['casco'],
        'glove' => ['guante'],
        'drill' => ['taladro', 'rotomartillo'],
        'safety' => ['seguridad'],
        'cut' => ['anticorte'],
        'resistant' => ['anticorte'],
        'welding' => ['soldadura'],
        'grinder' => ['esmeril'],
        'saw' => ['sierra'],
        'wrench' => ['llave'],
        'bolt' => ['perno'],
        'nut' => ['tuerca'],
        'screw' => ['tornillo'],
        'screwdriver' => ['destornillador'],
        'mask' => ['mascarilla'],
        'respirator' => ['respirador'],
        'goggles' => ['lentes'],
        'glasses' => ['lentes'],
        'earplug' => ['tapones'],
        'earmuff' => ['orejera'],
        'harness' => ['arnes'],
        'tape' => ['cinta'],
        'cleaning' => ['limpieza'],
        'soap' => ['jabon'],
        'bag' => ['bolsa'],
        'box' => ['caja'],
        'pump' => ['bomba'],
        'valve' => ['valvula'],
        'bearing' => ['rodamiento'],
        'measure' => ['medicion'],
        'meter' => ['medicion'],
        'tool' => ['herramienta'],
        'paint' => ['pintura'],
        'ladder' => ['escalera'],
        'rope' => ['cuerda'],
        'ojos' => ['lentes'],
        'ocular' => ['lentes'],
        'visual' => ['lentes'],
        'cabeza' => ['casco'],
        'pies' => ['botas'],
        'calzado' => ['botas'],
        'oido' => ['orejera', 'tapones'],
        'respirar' => ['respirador', 'mascarilla'],
        'cortar' => ['anticorte'],
        'soldadora' => ['soldadura', 'soldar'],
        'soldadura' => ['soldadora', 'soldar'],
        'soldar' => ['soldadura', 'soldadora'],
        'limpieza' => ['limpiador', 'aseo'],
        'limpiador' => ['limpieza', 'aseo'],
        'aseo' => ['limpieza', 'limpiador'],
        'auditiva' => ['auditivo', 'orejera'],
        'auditivo' => ['auditiva', 'orejera'],
        'orejera' => ['auditiva', 'auditivo'],
        'respiratoria' => ['respirador', 'mascarilla'],
        'electrica' => ['electrico'],
        'electrico' => ['electrica'],
        'medicion' => ['medir', 'instrumento'],
        'medir' => ['medicion'],
        'fijacion' => ['fijaciones', 'perno', 'tornillo'],
        'construccion' => ['obra', 'materiales'],
    ];

    /**
     * @return list<array{token: string, variants: list<string>, is_sku: bool}>
     */
    public static function tokenGroups(string $text, int $limit = self::MAX_TOKENS): array
    {
        $text = trim($text);

        if ($text === '') {
            return [];
        }

        $limit = max(1, $limit);
        $groups = [];
        $seen = [];

        foreach (self::skuCandidates($text) as $candidate) {
            $key = mb_strtolower($candidate);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $groups[] = ['token' => $candidate, 'variants' => self::variants($candidate), 'is_sku' => true];
        }

        $remaining = (string) preg_replace(self::NUMERIC_CODE_PATTERN, ' ', $text);
        $remaining = (string) preg_replace(self::SKU_PATTERN, ' ', $remaining);

        foreach (self::fractionCandidates($remaining) as $candidate) {
            $key = mb_strtolower($candidate);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $groups[] = ['token' => $candidate, 'variants' => self::variants($candidate), 'is_sku' => false];
        }

        $remaining = trim((string) preg_replace(self::FRACTION_PATTERN, ' ', $remaining));
        $words = preg_split('/[^\pL\pN]+/u', mb_strtolower($remaining)) ?: [];

        foreach ($words as $word) {
            $word = trim($word);

            if (! self::isSignificant($word) || isset($seen[$word])) {
                continue;
            }

            $seen[$word] = true;
            $groups[] = ['token' => $word, 'variants' => self::variants($word), 'is_sku' => false];

            if (count($groups) >= $limit) {
                break;
            }
        }

        return array_slice($groups, 0, $limit);
    }

    /**
     * Variantes de una palabra para comparar contra el catálogo.
     *
     * @return list<string>
     */
    public static function variants(string $word): array
    {
        $word = mb_strtolower(trim($word));

        if ($word === '') {
            return [];
        }

        $variants = [$word];
        $ascii = Str::ascii($word);

        if ($ascii !== $word) {
            $variants[] = $ascii;
        }

        if (preg_match('/\d/', $word) === 1 && preg_match('/[^\pL\pN]/u', $word) === 1) {
            $compact = (string) preg_replace('/[^\pL\pN]+/u', '', $word);

            if (mb_strlen($compact) >= 4) {
                $variants[] = $compact;
            }

            $spaced = trim((string) preg_replace('/[^\pL\pN]+/u', ' ', $word));

            if ($spaced !== '') {
                $variants[] = $spaced;
            }
        }

        foreach (array_values($variants) as $base) {
            if (str_ends_with($base, 'es') && mb_strlen($base) > 4) {
                $stem = mb_substr($base, 0, -2);

                if (mb_strlen($stem) >= 4) {
                    $variants[] = $stem;
                }
            }

            if (str_ends_with($base, 's') && mb_strlen($base) > 3) {
                $stem = mb_substr($base, 0, -1);

                if (mb_strlen($stem) >= 4) {
                    $variants[] = $stem;
                }
            }

            if (str_ends_with($base, 'a') && mb_strlen($base) >= 5) {
                $variants[] = mb_substr($base, 0, -1).'o';
            }

            if (str_ends_with($base, 'o') && mb_strlen($base) >= 5) {
                $variants[] = mb_substr($base, 0, -1).'a';
            }
        }

        foreach (array_unique($variants) as $base) {
            foreach (self::SYNONYMS[$base] ?? [] as $synonym) {
                $variants[] = $synonym;
            }
        }

        $result = [];

        foreach ($variants as $variant) {
            $variant = trim((string) $variant);

            if ($variant === '') {
                continue;
            }

            $result[$variant] = true;
            $asciiVariant = Str::ascii($variant);

            if ($asciiVariant !== '') {
                $result[$asciiVariant] = true;
            }
        }

        return array_values(array_map(
            static fn (string|int $value): string => (string) $value,
            array_keys($result),
        ));
    }

    /**
     * Texto normalizado para scoring: minúsculas, sin acentos ni puntuación.
     */
    public static function normalize(string $text): string
    {
        $text = Str::ascii(mb_strtolower($text, 'UTF-8'));
        $text = (string) preg_replace('/[^\pL\pN]+/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Limpia HTML y CSS crudo que arrastran las fichas de proveedor.
     */
    public static function cleanDescription(?string $text): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        $clean = (string) preg_replace('/<script\b[^>]*>.*?<\/script>/is', ' ', $text);
        $clean = (string) preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $clean);
        $clean = (string) preg_replace('/(?:^|\s)(?:[.#][\w-]+[^\{]*|@media[^\{]*)\s*\{[^{}]*\}/s', ' ', $clean);
        $clean = (string) preg_replace('/(?:^|\s)[a-z][\w-]*\s*\{[^{}]*\}/i', ' ', $clean);
        $clean = strip_tags($clean);
        $clean = html_entity_decode($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $clean = (string) preg_replace('/\s+/u', ' ', $clean);

        return trim($clean);
    }

    /**
     * @return list<string>
     */
    private static function skuCandidates(string $text): array
    {
        preg_match_all(self::SKU_PATTERN, $text, $matches);
        preg_match_all(self::NUMERIC_CODE_PATTERN, $text, $numericMatches);

        return array_values(array_unique(array_map(
            static fn (string $value): string => trim($value),
            array_merge($matches[0] ?? [], $numericMatches[0] ?? []),
        )));
    }

    /**
     * @return list<string>
     */
    private static function fractionCandidates(string $text): array
    {
        preg_match_all(self::FRACTION_PATTERN, $text, $matches);

        return array_values(array_unique(array_map(
            static fn (string $value): string => (string) preg_replace('/\s+/', '', $value),
            $matches[0] ?? [],
        )));
    }

    private static function isSignificant(string $word): bool
    {
        if ($word === '' || in_array($word, self::STOPWORDS, true)) {
            return false;
        }

        if (preg_match('/\d/', $word) === 1) {
            return mb_strlen($word) >= 3 || preg_match('/[a-z]/', $word) === 1;
        }

        return mb_strlen($word) >= 3;
    }
}
