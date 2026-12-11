<?php

namespace App\Support;

/**
 * Base de conocimiento pública de BRAVO y de las guías del sitio.
 *
 * La metadata vive aquí y el contenido extenso en
 * `resources/data/guias/{id}.php`. Es la única fuente de verdad para el
 * prompt del asistente, el índice y las páginas de guía.
 */
final class PublicGuides
{
    private const CORE_IDS = ['comprar', 'registro', 'despacho'];

    /** @var list<array<string, mixed>>|null */
    private static ?array $cache = null;

    /**
     * @var array<string, array{
     *     short: string,
     *     title: string,
     *     summary: string,
     *     steps: list<string>,
     *     cta_label: string,
     *     cta_route: string,
     *     keywords: list<string>,
     *     categories?: list<string>,
     *     group?: string,
     *     reading_minutes?: int
     * }>
     */
    private const GUIDES = [
        'comprar' => [
            'short' => 'Comprar',
            'title' => 'Cómo comprar y cotizar',
            'summary' => 'Busca en el catálogo, revisa precios netos y pide una cotización referencial.',
            'steps' => [
                'Busca en el catálogo por categoría o con el buscador.',
                'Los precios son netos de referencia: al final suma IVA.',
                'Si no encuentras el producto, manda el listado en texto, Excel, CSV o PDF.',
                'Al registrar la empresa accedes a descuentos y condiciones especiales.',
                'La cotización formal vale 7 días y no reserva inventario.',
            ],
            'cta_label' => 'Cotizar ahora',
            'cta_route' => 'rfq.public.create',
            'keywords' => ['comprar', 'compra', 'cotizar', 'cotizacion', 'producto', 'catalogo', 'stock'],
            'group' => 'compra',
            'reading_minutes' => 4,
        ],
        'registro' => [
            'short' => 'Registro B2B',
            'title' => 'Registro empresa y descuentos B2B',
            'summary' => 'Crea la cuenta de la empresa por RUT y accede a descuentos.',
            'steps' => [
                'Registra la empresa con RUT y datos de contacto.',
                'Verificamos la empresa y activamos la membresía.',
                'Suma usuarios por departamento con permisos de compra.',
                'Con la cuenta activa accedes a descuentos, precios preferentes y facturas.',
            ],
            'cta_label' => 'Crear cuenta empresa',
            'cta_route' => 'empresa.registro',
            'keywords' => ['registro', 'registrar', 'cuenta', 'empresa', 'rut', 'precio', 'precios', 'b2b', 'membresia'],
            'group' => 'compra',
            'reading_minutes' => 4,
        ],
        'despacho' => [
            'short' => 'Despacho',
            'title' => 'Despacho, pagos y facturación',
            'summary' => 'El despacho se cotiza por zona; pagas por transferencia y descargas tus DTE.',
            'steps' => [
                'El despacho se cobra según la zona de entrega; no hay gratuidad automática.',
                'Las condiciones especiales las aprueba el equipo comercial.',
                'Pagas por transferencia con comprobante; Webpay se habilita cuando la operación lo permita.',
                'La factura, la guía de despacho y las notas de crédito se descargan del portal.',
            ],
            'cta_label' => 'Hablar con ventas',
            'cta_route' => 'contacto',
            'keywords' => ['despacho', 'entrega', 'envio', 'pago', 'transferencia', 'webpay', 'factura', 'dte', 'guia'],
            'group' => 'compra',
            'reading_minutes' => 4,
        ],
        'epp' => [
            'short' => 'Guía EPP',
            'title' => 'Cómo elegir EPP según el riesgo de la tarea',
            'summary' => 'Cabeza, ojos, oídos, vías respiratorias, manos, pies y caídas: qué mirar antes de comprar.',
            'steps' => [
                'Identifica el peligro real de la tarea y quién está expuesto.',
                'Define la norma o certificación exigida por tu prevencionista.',
                'Selecciona la talla, el ajuste y la compatibilidad entre equipos.',
                'Capacita en uso, inspección y reemplazo.',
                'Registra la entrega y la vida útil del EPP.',
            ],
            'cta_label' => 'Ver seguridad y EPP',
            'cta_route' => 'catalogo',
            'keywords' => ['epp', 'seguridad', 'casco', 'guante', 'lente', 'respirador', 'auditiva', 'calzado'],
            'categories' => ['seguridad-y-epp', 'proteccion-visual', 'proteccion-auditiva', 'proteccion-respiratoria', 'calzado-seguridad'],
            'group' => 'tecnica',
            'reading_minutes' => 6,
        ],
        'guantes' => [
            'short' => 'Guía guantes',
            'title' => 'Guantes anticorte: EN 388 y niveles ANSI A1–A9',
            'summary' => 'Qué significan los cuatro dígitos de la EN 388, la escala A–F y los niveles ANSI/ISEA A1–A9 para elegir sin sobreproteger.',
            'steps' => [
                'Identifica el riesgo: corte, abrasión, punción, desgarro o químico.',
                'Lee el pictograma EN 388 y sus cuatro niveles.',
                'Si la ficha es ANSI/ISEA 105, revisa el nivel A1–A9 y su gramaje.',
                'Prueba talla y destreza; un guante incómodo se saca.',
                'Reemplaza cuando hay cortes, rigidez o pérdida de agarre.',
            ],
            'cta_label' => 'Cotizar guantes',
            'cta_route' => 'catalogo',
            'keywords' => ['guante', 'anticorte', 'en 388', 'nivel 5', 'nitrilo', 'manos', 'a1', 'a9', 'ansi', 'isea', 'corte'],
            'categories' => ['proteccion-manos'],
            'group' => 'tecnica',
            'reading_minutes' => 6,
        ],
        'cascos' => [
            'short' => 'Guía cascos',
            'title' => 'Cascos de seguridad: clases, ajuste y reemplazo',
            'summary' => 'Cómo elegir un casco dieléctrico o industrial y cuándo sacarlo de servicio.',
            'steps' => [
                'Define si necesitas protección dieléctrica o impacto general.',
                'Ajusta el arnés y verifica el espacio de aire.',
                'Revisa grietas, suspensión y fecha de fabricación.',
                'Reemplaza tras un impacto fuerte o según vida útil del fabricante.',
            ],
            'cta_label' => 'Cotizar cascos',
            'cta_route' => 'catalogo',
            'keywords' => ['casco', 'craneal', 'dielectrico', 'nch 461', 'arnes', 'seguridad'],
            'categories' => ['proteccion-cabeza'],
            'group' => 'tecnica',
            'reading_minutes' => 5,
        ],
        'fijaciones' => [
            'short' => 'Guía fijaciones',
            'title' => 'Pernos y anclajes: cómo especificar una fijación segura',
            'summary' => 'Diámetro, rosca, grado, longitud, sustrato y torque: los datos que no pueden faltar.',
            'steps' => [
                'Identifica el sustrato: hormigón, acero, madera o mampostería.',
                'Define carga, vibración y exposición ambiental.',
                'Elige tipo de anclaje y grado del perno.',
                'Especifica torque y verifica con el fabricante.',
            ],
            'cta_label' => 'Ver fijaciones',
            'cta_route' => 'catalogo',
            'keywords' => ['perno', 'anclaje', 'tuerca', 'golilla', 'tornillo', 'grado 8.8', 'torque'],
            'categories' => ['pernos-y-fijaciones', 'anclajes', 'pernos', 'tuercas-y-golillas'],
            'group' => 'tecnica',
            'reading_minutes' => 6,
        ],
        'abrasivos' => [
            'short' => 'Guía abrasivos',
            'title' => 'Discos de corte y desbaste: cómo elegir y usar',
            'summary' => 'Material, diámetro, espesor, RPM y tipo de disco según la tarea.',
            'steps' => [
                'Define el material a cortar o desbastar.',
                'Verifica el diámetro y las RPM máximas de la máquina.',
                'Elige disco de corte o desbaste según la tarea.',
                'Usa protección ocular y facial, y nunca superes las RPM.',
            ],
            'cta_label' => 'Ver abrasivos',
            'cta_route' => 'catalogo',
            'keywords' => ['disco', 'corte', 'desbaste', 'abrasivo', 'inox', 'metal', 'rpm'],
            'categories' => ['discos-y-abrasivos'],
            'group' => 'tecnica',
            'reading_minutes' => 5,
        ],
        'medicion' => [
            'short' => 'Guía medición',
            'title' => 'Medición en obra: instrumentos y tolerancias',
            'summary' => 'Huincha, nivel, calibre y nivel láser: cuándo usar cada uno y cómo evitar errores.',
            'steps' => [
                'Define qué magnitud necesitas medir y con qué tolerancia.',
                'Elige el instrumento adecuado y verifica su calibración.',
                'Toma varias lecturas y registra la condición.',
                'Protege el equipo de polvo, agua y golpes.',
            ],
            'cta_label' => 'Ver medición',
            'cta_route' => 'catalogo',
            'keywords' => ['medicion', 'huincha', 'nivel laser', 'calibre', 'micrometro', 'escuadra'],
            'categories' => ['medicion'],
            'group' => 'tecnica',
            'reading_minutes' => 5,
        ],
        'soldadura' => [
            'short' => 'Guía soldadura',
            'title' => 'Consumibles de soldadura: electrodos, MIG y TIG',
            'summary' => 'Cómo elegir el consumible según el proceso, el material y la posición de soldadura.',
            'steps' => [
                'Define proceso, material base y espesor.',
                'Elige electrodo o alambre compatible.',
                'Ajusta amperaje, polaridad y gas de protección.',
                'Controla humedad, limpieza y ventilación.',
            ],
            'cta_label' => 'Ver soldadura',
            'cta_route' => 'catalogo',
            'keywords' => ['soldadura', 'electrodo', 'mig', 'tig', 'alambre', 'gas', 'acero'],
            'categories' => ['soldadura', 'soldadoras'],
            'group' => 'tecnica',
            'reading_minutes' => 6,
        ],
        'arneses' => [
            'short' => 'Guía altura',
            'title' => 'Trabajo en altura: arnés, eslinga y línea de vida',
            'summary' => 'Componentes de un sistema anticaídas y los puntos que se inspeccionan antes de usar.',
            'steps' => [
                'Define el tipo de trabajo y la altura de caída.',
                'Elige arnés, conector y absorbedor compatibles.',
                'Verifica punto de anclaje y distancia libre de caída.',
                'Inspecciona etiquetas, costuras y costuras antes de cada uso.',
            ],
            'cta_label' => 'Ver protección caídas',
            'cta_route' => 'catalogo',
            'keywords' => ['arnes', 'caida', 'linea de vida', 'eslinga', 'altura', 'anclaje'],
            'categories' => ['proteccion-caidas'],
            'group' => 'tecnica',
            'reading_minutes' => 6,
        ],
        'aseo' => [
            'short' => 'Guía aseo',
            'title' => 'Aseo industrial: productos, dilución y seguridad',
            'summary' => 'Cómo elegir limpiadores, diluir correctamente y proteger a quien los usa.',
            'steps' => [
                'Identifica la superficie y el tipo de suciedad.',
                'Revisa la ficha de seguridad y la dilución indicada.',
                'Usa guantes, protección ocular y ventilación.',
                'Almacena separado y rotulado, fuera del alcance de terceros.',
            ],
            'cta_label' => 'Ver aseo industrial',
            'cta_route' => 'catalogo',
            'keywords' => ['aseo', 'limpieza', 'detergente', 'desinfectante', 'dilucion', 'quimico'],
            'categories' => ['aseo-industrial', 'insumos-de-faena'],
            'group' => 'tecnica',
            'reading_minutes' => 5,
        ],
        'herramientas-electricas' => [
            'short' => 'Guía herramientas',
            'title' => 'Herramientas eléctricas: potencia, disco y seguridad',
            'summary' => 'Cómo elegir taladros, esmeriles y sierras según la tarea y el ambiente.',
            'steps' => [
                'Define material, frecuencia de uso y ambiente.',
                'Elige potencia, velocidad y tipo de disco.',
                'Verifica voltaje, batería y accesorios compatibles.',
                'Usa EPP y revisa cable, guarda y ventilación.',
            ],
            'cta_label' => 'Ver herramientas',
            'cta_route' => 'catalogo',
            'keywords' => ['taladro', 'esmeril', 'amoladora', 'sierra', 'herramienta electrica', 'bateria'],
            'categories' => ['herramientas-electricas', 'herramientas'],
            'group' => 'tecnica',
            'reading_minutes' => 6,
        ],
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $guides = [];

        foreach (self::GUIDES as $id => $metadata) {
            $content = self::content($id);

            $guides[] = $metadata + [
                'id' => $id,
                'intro' => $content['intro'] ?? [],
                'sections' => $content['sections'] ?? [],
                'faq' => $content['faq'] ?? [],
                'categories' => $metadata['categories'] ?? [],
            ];
        }

        return self::$cache = $guides;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $id): ?array
    {
        foreach (self::all() as $guide) {
            if ($guide['id'] === $id) {
                return $guide;
            }
        }

        return null;
    }

    /**
     * Guías relacionadas con una categoría de producto.
     *
     * @param  list<string|null>  $slugs
     * @return list<array<string, mixed>>
     */
    public static function forCategories(array $slugs): array
    {
        $map = [
            'seguridad-y-epp' => 'epp',
            'proteccion-visual' => 'epp',
            'proteccion-auditiva' => 'epp',
            'proteccion-respiratoria' => 'epp',
            'calzado-seguridad' => 'epp',
            'proteccion-manos' => 'guantes',
            'proteccion-cabeza' => 'cascos',
            'proteccion-caidas' => 'arneses',
            'pernos-y-fijaciones' => 'fijaciones',
            'anclajes' => 'fijaciones',
            'pernos' => 'fijaciones',
            'tuercas-y-golillas' => 'fijaciones',
            'discos-y-abrasivos' => 'abrasivos',
            'consumibles' => 'abrasivos',
            'soldadura' => 'soldadura',
            'soldadoras' => 'soldadura',
            'maquinaria-y-equipos' => 'soldadura',
            'medicion' => 'medicion',
            'herramientas' => 'herramientas-electricas',
            'herramientas-electricas' => 'herramientas-electricas',
            'aseo-industrial' => 'aseo',
            'insumos-de-faena' => 'aseo',
        ];

        $ids = [];

        foreach (array_filter($slugs) as $slug) {
            if (isset($map[$slug]) && ! in_array($map[$slug], $ids, true)) {
                $ids[] = $map[$slug];
            }
        }

        return array_values(array_filter(array_map([self::class, 'find'], $ids)));
    }

    public static function promptContext(): string
    {
        $lines = [];

        foreach (self::CORE_IDS as $id) {
            $guide = self::find($id);

            if ($guide === null) {
                continue;
            }

            $lines[] = "{$guide['title']}: {$guide['summary']}";

            foreach ($guide['steps'] as $step) {
                $lines[] = "- {$step}";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * El registro puede estar cerrado en preview: en ese caso se deriva a contacto.
     *
     * @return array{label: string, url: string}
     */
    public static function registrationCta(): array
    {
        if (config('obrava.preview.company_registration_enabled', false)) {
            return [
                'label' => 'Crear cuenta empresa',
                'url' => route('empresa.registro'),
            ];
        }

        return [
            'label' => 'Solicitar acceso empresa',
            'url' => route('contacto'),
        ];
    }

    /**
     * @return array{intro?: list<string>, sections?: list<array<string, mixed>>, faq?: list<array{question: string, answer: string}>}
     */
    private static function content(string $id): array
    {
        $path = resource_path("data/guias/{$id}.php");

        if (! is_file($path)) {
            return [];
        }

        $content = require $path;

        return is_array($content) ? $content : [];
    }
}
