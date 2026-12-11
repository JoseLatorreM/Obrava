<?php

namespace App\Services\Taxonomy;

use App\Support\SearchText;
use App\Support\Taxonomy;

/**
 * Clasifica nombres de categoría, producto o marca en una hoja de la
 * taxonomía pública. Es determinístico y no depende de IA.
 */
final class TaxonomyClassifier
{
    /**
     * Palabras clave por hoja. El orden importa: las hojas más específicas van
     * primero y las genéricas al final.
     *
     * @var array<string, list<string>>
     */
    private const KEYWORDS = [
        // Seguridad y EPP
        'proteccion-caidas' => ['arnes', 'arneses', 'caida', 'caidas', 'linea de vida', 'eslinga', 'eslingas', 'detencion de caidas', 'posicionamiento', 'lifeline', 'retractil', 'retractiles', 'cinturon', 'cinturones', 'rescate', 'conector', 'conectores', 'mosqueton', 'mosquetones'],
        'calzado-seguridad' => ['calzado de seguridad', 'botin', 'botines', 'zapato de seguridad', 'zapatos de seguridad', 'puntera'],
        'proteccion-respiratoria' => ['respirador', 'respiradores', 'mascara', 'mascaras', 'mascarilla', 'mascarillas', 'respiracion', 'filtro', 'filtros', 'polvo', 'vapores'],
        'proteccion-auditiva' => ['auditiva', 'auditivo', 'orejera', 'orejeras', 'tapon', 'tapones', 'proteccion auditiva', 'fono'],
        'proteccion-visual' => ['lente', 'lentes', 'gafas', 'goggles', 'anteojos', 'careta facial', 'pantalla facial', 'proteccion visual'],
        'proteccion-cabeza' => ['casco', 'cascos', 'craneal', 'proteccion craneal'],
        'proteccion-manos' => ['guante', 'guantes', 'anticorte', 'proteccion manos'],

        // Pernos y fijaciones
        'adhesivos-estructurales' => ['adhesivo estructural', 'adhesivos estructurales', 'epoxi', 'epoxy', 'loctite', 'sellador estructural', 'pegamento estructural'],
        'anclajes' => ['anclaje', 'anclajes', 'tarugo', 'tarugos', 'perno de anclaje', 'ancla', 'anchor'],
        'tuercas-y-golillas' => ['tuerca', 'tuercas', 'golilla', 'golillas', 'arandela', 'arandelas', 'washer'],
        'pernos' => ['perno', 'pernos', 'tornillo', 'tornillos', 'esparrago', 'esparragos', 'birlo', 'birlos'],

        // Consumibles
        'soldadura' => ['soldadura', 'soldaduras', 'electrodo', 'electrodos', 'alambre mig', 'varilla de soldar', 'flux', 'soldante', 'mig', 'tig'],
        'discos-y-abrasivos' => ['disco', 'discos', 'abrasivo', 'abrasivos', 'lija', 'lijas', 'desbaste', 'rueda de corte', 'diamante'],
        'lubricantes' => ['lubricante', 'lubricantes', 'aceite', 'aceites', 'grasa', 'grasas', 'penetrante', 'wd 40', 'wd40'],
        'quimicos' => ['quimico', 'quimicos', 'limpiador', 'limpiadores', 'solvente', 'solventes', 'pintura', 'pinturas', 'aerosol', 'silicona', 'sellador', 'desengrasante', 'aditivo'],

        // Materiales
        'morteros-y-grouts' => ['mortero', 'morteros', 'grout', 'grouts', 'frague', 'nivelacion', 'nivelante', 'hormigon', 'concreto', 'cemento', 'yeso'],
        'mallas' => ['malla', 'mallas', 'acma', 'electrosoldada', 'malla rachel'],
        'perfiles' => ['perfil', 'perfiles', 'viga', 'vigas', 'angulo', 'angulos', 'canal', 'pletina'],
        'aceros' => ['acero', 'aceros', 'barra', 'barras', 'plancha', 'planchas', 'fierro', 'hierro', 'tubo estructural', 'inoxidable'],

        // Maquinaria y equipos
        'soldadoras' => ['soldadora', 'soldadoras', 'inverter', 'maquina de soldar', 'equipo de soldar'],
        'compresores' => ['compresor', 'compresores', 'aire comprimido'],
        'generadores' => ['generador', 'generadores', 'grupo electrogeno', 'planta electrica'],
        'bombas' => ['bomba', 'bombas', 'motobomba', 'electrobomba', 'sumergible', 'hidraulica', 'hidraulico'],
        'izaje' => ['tecle', 'tecles', 'polipasto', 'polipastos', 'guinche', 'winche', 'winches', 'grua', 'gruas'],

        // Ferretería y accesorios
        'abrazaderas' => ['abrazadera', 'abrazaderas', 'clip', 'clips', 'grapa', 'grapas', 'sujecion', 'sujetador'],
        'cadenas' => ['cadena', 'cadenas', 'grillete', 'grilletes', 'eslabon', 'eslabones'],
        'mangueras' => ['manguera', 'mangueras', 'manga', 'mangas'],
        'fittings' => ['fitting', 'fittings', 'conexion', 'conexiones', 'union', 'uniones', 'codo', 'codos', 'tee', 'tees', 'valvula', 'valvulas', 'niple', 'niples', 'adaptador', 'adaptadores', 'reductor', 'reductores', 'brida'],
        'cables' => ['cable', 'cables', 'cabo', 'cabos', 'alambre', 'alambres', 'cordel', 'cordon', 'cuerda', 'cuerdas', 'guaya', 'guayas'],

        // Herramientas
        'herramientas-neumaticas' => ['neumatico', 'neumatica', 'neumaticos', 'neumaticas', 'pistola de aire', 'clavadora', 'engrapadora', 'llave de impacto'],
        'herramientas-electricas' => ['taladro', 'taladros', 'rotomartillo', 'rotomartillos', 'esmeril', 'esmeriles', 'amoladora', 'amoladoras', 'lijadora', 'lijadoras', 'atornillador', 'atornilladores', 'demoledor', 'demoledores', 'motosierra', 'motosierras', 'ingleteadora', 'inglete', 'tronzadora', 'rebordeadora', 'rectificador', 'bateria', 'baterias', 'percutor', 'pulidora', 'sierra', 'sierras', 'broca', 'brocas'],
        'medicion' => ['medicion', 'huincha', 'huinchas', 'cinta metrica', 'nivel laser', 'calibre', 'micrometro', 'escuadra', 'flexometro', 'teodolito', 'trazado'],
        'corte-y-preparacion-de-tubos' => ['cortatubo', 'cortatubos', 'doblador', 'dobladores', 'roscadora', 'terraja', 'prensa de tubo', 'tuberia'],
        'herramientas-manuales' => ['llave', 'llaves', 'destornillador', 'destornilladores', 'alicate', 'alicates', 'martillo', 'martillos', 'serrucho', 'nivel', 'cuchillo', 'dado', 'dados', 'picota', 'combo', 'sargento', 'sargentos', 'prensa', 'prensas', 'lima', 'limas', 'escofina', 'escofinas', 'hacha', 'paleta', 'fratacho', 'espatula', 'extractor', 'extractores', 'escariador', 'escariadores', 'fresa', 'fresas', 'moleteador', 'moleteadores', 'corchetera', 'corcheteras', 'horqueta', 'horquetas', 'barre hoja', 'barre hojas', 'porta macho', 'porta machos', 'terraja', 'terrajas', 'corta perno', 'corta pernos', 'tijera', 'tijeras', 'inserto', 'insertos', 'barrote', 'barrotes'],

        // Insumos de faena
        'aseo-industrial' => ['aseo', 'limpieza', 'papel higienico', 'jabon', 'jabones', 'basura', 'desinfectante', 'cloro', 'detergente', 'escoba', 'trapeador'],
        'vestuario' => ['vestuario', 'polera', 'poleras', 'pantalon', 'pantalones', 'buzo', 'buzos', 'delantal', 'delantales', 'ropa', 'camisa', 'camisas', 'parka', 'chaleco', 'calcetines'],
        'senalizacion' => ['senalizacion', 'cono', 'conos', 'cinta de peligro', 'letrero', 'letreros', 'baliza', 'balizas', 'senal', 'demarcacion', 'hito'],
        'botiquin' => ['botiquin', 'botiquines', 'curita', 'curitas', 'venda', 'vendas', 'primeros auxilios', 'gasa', 'gasas'],
    ];

    /**
     * Marcas conocidas y su hoja por defecto cuando ni el producto ni la
     * categoría entregan una pista.
     *
     * @var array<string, string>
     */
    private const BRAND_LEAVES = [
        'makita' => 'herramientas-electricas',
        'bosch' => 'herramientas-electricas',
        'dewalt' => 'herramientas-electricas',
        'milwaukee' => 'herramientas-electricas',
        'einhell' => 'herramientas-electricas',
        'dremel' => 'herramientas-electricas',
        'black decker' => 'herramientas-electricas',
        'husqvarna' => 'herramientas-electricas',
        'greenlee' => 'herramientas-electricas',
        'gys' => 'soldadoras',
        'bellota' => 'herramientas-manuales',
        'irwin' => 'herramientas-manuales',
        'knipex' => 'herramientas-manuales',
        'corchoprem' => 'herramientas-manuales',
        'femi' => 'herramientas-manuales',
        'ridgid' => 'herramientas-manuales',
        'force' => 'herramientas-manuales',
        'ronix' => 'herramientas-manuales',
        'ronin' => 'herramientas-manuales',
        'smart tools' => 'herramientas-manuales',
        'hermanos villar' => 'herramientas-manuales',
        'permatex' => 'quimicos',
        'marson' => 'pernos',
    ];

    public function classify(?string $categoryName = null, ?string $productName = null, ?string $brandName = null): string
    {
        $category = SearchText::normalize((string) $categoryName);
        $product = SearchText::normalize((string) $productName);
        $brand = SearchText::normalize((string) $brandName);

        // Categorías compuestas que mezclan herramienta y fijación.
        if ($category !== '' && (str_contains($category, 'tijera') || str_contains($category, 'corta perno'))) {
            return 'herramientas-manuales';
        }

        // La categoría del proveedor suele ser más específica que el título crudo.
        foreach (self::KEYWORDS as $leaf => $keywords) {
            if ($category !== '' && $this->containsAny($category, $keywords)) {
                return $leaf;
            }
        }

        foreach (self::KEYWORDS as $leaf => $keywords) {
            if ($product !== '' && $this->containsAny($product, $keywords)) {
                return $leaf;
            }
        }

        if ($brand !== '') {
            foreach (self::BRAND_LEAVES as $brandKey => $leaf) {
                if (str_contains($brand, $brandKey)) {
                    return $leaf;
                }
            }
        }

        foreach (Taxonomy::roots() as $root) {
            $rootName = SearchText::normalize($root['name']);

            if ($category !== '' && $rootName !== '' && str_contains($category, $rootName)) {
                return $root['default_leaf'];
            }
        }

        return Taxonomy::fallbackLeaf();
    }

    /**
     * @param  list<string>  $keywords
     */
    private function containsAny(string $haystack, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (preg_match('/\b'.preg_quote($keyword, '/').'\b/u', $haystack) === 1) {
                return true;
            }
        }

        return false;
    }
}
