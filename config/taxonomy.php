<?php

/**
 * Taxonomía pública del catálogo.
 *
 * Máximo 8 raíces y 3 niveles; las hojas agrupan productos y las marcas son
 * filtros, nunca categorías. Los importadores y el comando
 * `obrava:taxonomy-cleanup` usan esta definición como única fuente de verdad.
 */
return [
    'roots' => [
        [
            'slug' => 'seguridad-y-epp',
            'name' => 'Seguridad y EPP',
            'default_leaf' => 'proteccion-cabeza',
            'children' => [
                ['slug' => 'proteccion-cabeza', 'name' => 'Protección cabeza'],
                ['slug' => 'proteccion-visual', 'name' => 'Protección visual'],
                ['slug' => 'proteccion-auditiva', 'name' => 'Protección auditiva'],
                ['slug' => 'proteccion-respiratoria', 'name' => 'Protección respiratoria'],
                ['slug' => 'proteccion-manos', 'name' => 'Protección manos'],
                ['slug' => 'calzado-seguridad', 'name' => 'Calzado de seguridad'],
                ['slug' => 'proteccion-caidas', 'name' => 'Protección caídas'],
            ],
        ],
        [
            'slug' => 'pernos-y-fijaciones',
            'name' => 'Pernos y fijaciones',
            'default_leaf' => 'pernos',
            'children' => [
                ['slug' => 'anclajes', 'name' => 'Anclajes'],
                ['slug' => 'pernos', 'name' => 'Pernos y tornillos'],
                ['slug' => 'tuercas-y-golillas', 'name' => 'Tuercas y golillas'],
                ['slug' => 'adhesivos-estructurales', 'name' => 'Adhesivos estructurales'],
            ],
        ],
        [
            'slug' => 'herramientas',
            'name' => 'Herramientas',
            'default_leaf' => 'herramientas-manuales',
            'children' => [
                ['slug' => 'herramientas-manuales', 'name' => 'Herramientas manuales'],
                ['slug' => 'herramientas-electricas', 'name' => 'Herramientas eléctricas'],
                ['slug' => 'herramientas-neumaticas', 'name' => 'Herramientas neumáticas'],
                ['slug' => 'medicion', 'name' => 'Medición'],
                ['slug' => 'corte-y-preparacion-de-tubos', 'name' => 'Corte y preparación de tubos'],
            ],
        ],
        [
            'slug' => 'consumibles',
            'name' => 'Consumibles',
            'default_leaf' => 'discos-y-abrasivos',
            'children' => [
                ['slug' => 'discos-y-abrasivos', 'name' => 'Discos y abrasivos'],
                ['slug' => 'soldadura', 'name' => 'Soldadura'],
                ['slug' => 'lubricantes', 'name' => 'Lubricantes'],
                ['slug' => 'quimicos', 'name' => 'Químicos'],
            ],
        ],
        [
            'slug' => 'materiales',
            'name' => 'Materiales',
            'default_leaf' => 'aceros',
            'children' => [
                ['slug' => 'morteros-y-grouts', 'name' => 'Morteros y grouts'],
                ['slug' => 'aceros', 'name' => 'Aceros'],
                ['slug' => 'mallas', 'name' => 'Mallas'],
                ['slug' => 'perfiles', 'name' => 'Perfiles'],
            ],
        ],
        [
            'slug' => 'maquinaria-y-equipos',
            'name' => 'Maquinaria y equipos',
            'default_leaf' => 'soldadoras',
            'children' => [
                ['slug' => 'soldadoras', 'name' => 'Soldadoras'],
                ['slug' => 'compresores', 'name' => 'Compresores'],
                ['slug' => 'generadores', 'name' => 'Generadores'],
                ['slug' => 'izaje', 'name' => 'Izaje'],
                ['slug' => 'bombas', 'name' => 'Bombas'],
            ],
        ],
        [
            'slug' => 'ferreteria-y-accesorios',
            'name' => 'Ferretería y accesorios',
            'default_leaf' => 'accesorios-generales',
            'children' => [
                ['slug' => 'abrazaderas', 'name' => 'Abrazaderas'],
                ['slug' => 'cadenas', 'name' => 'Cadenas'],
                ['slug' => 'cables', 'name' => 'Cables'],
                ['slug' => 'mangueras', 'name' => 'Mangueras'],
                ['slug' => 'fittings', 'name' => 'Fittings y conexiones'],
                ['slug' => 'accesorios-generales', 'name' => 'Accesorios generales'],
            ],
        ],
        [
            'slug' => 'insumos-de-faena',
            'name' => 'Insumos de faena',
            'default_leaf' => 'aseo-industrial',
            'children' => [
                ['slug' => 'aseo-industrial', 'name' => 'Aseo industrial'],
                ['slug' => 'vestuario', 'name' => 'Vestuario'],
                ['slug' => 'senalizacion', 'name' => 'Señalización'],
                ['slug' => 'botiquin', 'name' => 'Botiquín'],
            ],
        ],
    ],

    // Slugs que no pueden existir como categoría (sección 8.2 del análisis).
    'blacklist' => [
        '1-ton', '12', '2-ton', '34', '40-m', '50-m', '7', '9', 'vertical', 'recto',
        'manual', 'marca', 'taiwan', 'banda', 'concreto', 'metal', 'madera',
        'liquidacion', 'ofertas', 'albafer', 'andes-electronics', 'compac',
        'corchoprem', 'femi', 'greenlee', 'larzep', 'marson', 'ucesa', 'unite',
        'vellumoide', 'ridgid', 'force', 'ronin-ronix', 'smart-tools', 'marca-propia',
        'equip-lubric-control-fluido',
    ],

    // Marcas que hoy aparecen como categoría; deben ser filtro o página de marca.
    'brands_as_categories' => [
        'makita', 'bosch', 'dewalt', 'bellota', 'milwaukee', 'irwin', 'knipex',
        'husqvarna', 'einhell', 'dremel', 'blackdecker', 'everbrite', 'friedrich',
        'gys', 'hermanos-villar', 'permatex',
    ],

    'fallback_leaf' => 'accesorios-generales',
    'min_products_per_leaf' => 15,
];
