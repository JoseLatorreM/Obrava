<?php

return [
    'intro' => [
        'Medir bien no es tener el instrumento más caro: es elegir el instrumento adecuado, verificar su estado y repetir la lectura cuando el resultado importa. Una huincha estirada, un nivel descalibrado o un calibre con holgura pueden desplazar un error a toda la obra.',
        'Esta guía resume los instrumentos básicos, las tolerancias y las buenas prácticas para comprar y usar medición en terreno. No reemplaza los procedimientos de calidad de cada proyecto, pero ayuda a elegir con criterio.',
    ],
    'sections' => [
        [
            'title' => '1. Define qué vas a medir',
            'paragraphs' => [
                'No es lo mismo medir una distancia de varios metros que el diámetro de un eje o la planitud de una superficie. Antes de comprar, define la magnitud, el rango y la tolerancia aceptable. Una huincha de 8 m no sirve para verificar una décima de milímetro, y un calibre no reemplaza una huincha para trazar una línea de 10 m.',
                'También considera el ambiente: polvo, agua, vibración, temperatura y espacio disponible. Un instrumento preciso pero frágil puede no sobrevivir en obra; uno robusto pero poco preciso puede no servir para la tarea.',
            ],
            'bullets' => [
                'Magnitud: longitud, ángulo, nivel, diámetro o planitud.',
                'Rango y resolución necesarios.',
                'Tolerancia aceptable del trabajo.',
                'Condiciones de terreno y almacenamiento.',
            ],
        ],
        [
            'title' => '2. Huincha, flexómetro y trazado',
            'paragraphs' => [
                'La huincha es el instrumento más usado y el más maltratado. Revisa que la cinta no esté torcida, que el gancho no tenga juego y que el freno funcione. Para medidas largas, usa una cinta tensada y verifica con una segunda lectura; la flecha de la cinta puede introducir error.',
                'En trazado, una tiza, una escuadra y un nivel ayudan a mantener referencias. La escuadra debe estar limpia y sin rebabas. Si el trabajo exige repetibilidad, registra la temperatura y la referencia usada para que otra persona pueda reproducir la medición.',
            ],
            'bullets' => [
                'Revisa gancho, freno y torsión de la cinta.',
                'Tensa y verifica medidas largas.',
                'Usa escuadra y nivel para referencias.',
                'Registra condiciones cuando la precisión importe.',
            ],
        ],
        [
            'title' => '3. Calibre y micrómetro',
            'paragraphs' => [
                'El calibre sirve para medidas exteriores, interiores y profundidad, pero su precisión depende del estado de las mordazas y de la fuerza aplicada. El micrómetro es más preciso para espesores y diámetros pequeños, pero tiene un rango más acotado y requiere limpieza y calibración.',
                'Antes de usar, verifica el cero y limpia las superficies. No midas piezas calientes ni con rebabas. Guarda el instrumento en su estuche, sin apretar las mordazas, y revisa la calibración periódicamente. Un calibre golpeado puede marcar cualquier cosa.',
            ],
            'bullets' => [
                'Verifica el cero antes de medir.',
                'Limpia mordazas y superficies.',
                'No midas piezas calientes o con rebabas.',
                'Calibra y guarda en estuche.',
            ],
        ],
        [
            'title' => '4. Niveles y nivel láser',
            'paragraphs' => [
                'El nivel de burbuja es simple y confiable si está calibrado y limpio. El nivel láser acelera el trazado y la alineación, pero depende de la batería, el trípode y la distancia. Verifica la precisión del equipo y la estabilidad del montaje antes de confiar en una línea larga.',
                'La auto-nivelación no corrige un trípode inestable. En exteriores, la luz solar puede dificultar la visibilidad del haz; usa un detector si es necesario. Revisa la calibración del nivel con una prueba de giro o contra una referencia conocida.',
            ],
            'bullets' => [
                'Limpia y calibra el nivel de burbuja.',
                'Verifica estabilidad del trípode.',
                'Prueba el láser contra una referencia.',
                'Usa detector en exteriores si hace falta.',
            ],
        ],
        [
            'title' => '5. Errores frecuentes',
            'paragraphs' => [
                'Los errores más comunes son leer el instrumento desde un ángulo, confundir unidades, no verificar el cero y medir sobre una superficie sucia. También aparece el error de “medir dos veces con el mismo instrumento mal calibrado”: repetir no corrige la calibración, solo repite el error.',
                'Cuando una medida es crítica, usa un segundo método o un segundo instrumento. Registra la lectura y la referencia. Si dos mediciones no coinciden, detente y encuentra la causa antes de avanzar. En obra, una corrección temprana es más barata que un retrabajo.',
            ],
            'bullets' => [
                'Lee de frente y con buena luz.',
                'Confirma unidades y cero.',
                'Medición crítica: segundo método.',
                'Si hay discrepancia, investiga antes de avanzar.',
            ],
        ],
        [
            'title' => '6. Compra y mantenimiento',
            'paragraphs' => [
                'Especifica rango, resolución, precisión y tipo de uso. Para obra, prioriza robustez y protección contra polvo/agua; para taller o laboratorio, prioriza precisión y calibración. Pide certificado de calibración cuando el trabajo lo exija.',
                'Define un plan de mantenimiento: limpieza, almacenamiento, revisión de cero y calibración periódica. Un instrumento sin calibración documentada puede no ser aceptado en un control de calidad. OBRAVA puede cotizar el instrumento y los accesorios de calibración.',
            ],
            'bullets' => [
                'Rango, resolución y precisión explícitos.',
                'Robustez según ambiente.',
                'Certificado de calibración si aplica.',
                'Plan de revisión y almacenamiento.',
            ],
        ],
    ],
    'faq' => [
        [
            'question' => '¿Cada cuánto se calibra un calibre o micrómetro?',
            'answer' => 'Depende del uso y del procedimiento de calidad de tu empresa. En talleres con uso intensivo suele ser anual o semestral; en laboratorios, según el sistema de gestión. Lo importante es que la calibración esté documentada y que el instrumento se revise antes de cada uso.',
        ],
        [
            'question' => '¿Un nivel láser reemplaza al nivel de burbuja?',
            'answer' => 'No siempre. El láser acelera el trazado y la alineación, pero requiere montaje estable y verificación. El nivel de burbuja sigue siendo útil para comprobaciones rápidas y para trabajos donde el láser no es práctico.',
        ],
        [
            'question' => '¿Qué hago si dos instrumentos dan medidas distintas?',
            'answer' => 'No elijas la medida que te conviene. Verifica el cero, la limpieza y la calibración de ambos; usa una referencia conocida. Si la discrepancia persiste, detén el trabajo y resuelve la causa antes de continuar.',
        ],
    ],
];
