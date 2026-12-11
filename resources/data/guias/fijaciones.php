<?php

return [
    'intro' => [
        'Una fijación mal especificada no falla de inmediato: falla cuando la carga, la vibración o la corrosión hacen su trabajo. Pernos, tuercas, golillas y anclajes se eligen con datos concretos: sustrato, carga, diámetro, rosca, grado, longitud, torque y ambiente. “Un perno del 12” no es una especificación.',
        'Esta guía ordena los datos que debes llevar a la cotización y los errores que conviene evitar. No reemplaza el cálculo estructural ni las instrucciones del fabricante; en aplicaciones críticas, el diseño lo valida un profesional responsable.',
    ],
    'sections' => [
        [
            'title' => '1. Empieza por el sustrato y la carga',
            'paragraphs' => [
                'El sustrato define el tipo de anclaje: hormigón, albañilería, acero, madera o un material compuesto. Cada uno tiene mecanismos de fijación distintos y una norma de ensayo propia. Una fijación mecánica para hormigón no se comporta igual en ladrillo hueco, y una fijación química requiere una broca y una limpieza específicas.',
                'La carga también manda. Distingue carga estática, dinámica, de tracción, de corte o combinada; considera vibración, sismo y fluctuaciones de temperatura. Para cargas críticas o suspensas sobre personas, no improvises: usa componentes con certificación y cálculo de un profesional.',
            ],
            'bullets' => [
                'Identifica el material y su espesor útil.',
                'Define tipo, dirección y magnitud de la carga.',
                'Considera vibración, sismo y fatiga.',
                'En aplicaciones críticas, exige cálculo y certificación.',
            ],
        ],
        [
            'title' => '2. Pernos: diámetro, rosca y grado',
            'paragraphs' => [
                'El diámetro nominal y el paso de rosca deben coincidir con la tuerca y la herramienta. El grado (por ejemplo 8.8 o 10.9) indica resistencia mecánica, no tamaño: dos pernos del mismo diámetro pueden tener capacidades muy distintas. La longitud útil debe considerar el espesor de las piezas, la golilla y la tuerca, además de la rosca disponible.',
                'La rosca puede ser parcial o completa. En aplicaciones de corte, la rosca no debe quedar en el plano de unión. El tratamiento superficial (zincado, galvanizado, inoxidable) se elige por ambiente, no por estética: una costa o una planta con químicos exige una protección distinta.',
            ],
            'bullets' => [
                'Especifica diámetro y paso.',
                'Define grado y resistencia requerida.',
                'Calcula longitud útil con golillas y tuerca.',
                'Elige recubrimiento según ambiente.',
            ],
        ],
        [
            'title' => '3. Anclajes mecánicos y químicos',
            'paragraphs' => [
                'Los anclajes mecánicos trabajan por expansión, fricción o cuña. Los químicos usan una resina que se adhiere al sustrato y al vástago. Cada sistema tiene requisitos de perforación, limpieza, curado y temperatura. Un anclaje químico instalado con polvo en el orificio puede perder una parte importante de su capacidad.',
                'Antes de elegir, revisa la ficha del fabricante: diámetro de broca, profundidad mínima, distancia al borde, separación entre anclajes y tiempo de curado. Estos datos no son opcionales. Si el sustrato tiene fisuras o es desconocido, evalúa otro tipo de fijación o refuerzo.',
            ],
            'bullets' => [
                'Respeta diámetro, profundidad y limpieza del orificio.',
                'Controla tiempos de curado y temperatura.',
                'Revisa distancias al borde y entre anclajes.',
                'No uses anclajes químicos en sustratos fisurados sin evaluación.',
            ],
        ],
        [
            'title' => '4. Torque y control de apriete',
            'paragraphs' => [
                'El torque correcto genera la precarga que mantiene unida la fijación. Apretar “a ojo” puede dejar una unión floja o deformar la pieza. El valor depende del diámetro, el grado, la lubricación y el tipo de golilla. Usa la tabla del fabricante y una herramienta calibrada.',
                'En uniones críticas, el control puede incluir torque, ángulo o verificación posterior. La reutilización de pernos de alta resistencia y de tuercas autoblocantes debe seguir la recomendación del fabricante. Una golilla de presión no reemplaza una golilla plana cuando el diseño pide ambas.',
            ],
            'bullets' => [
                'Usa el torque indicado por el fabricante.',
                'Calibra la herramienta periódicamente.',
                'No reutilices componentes de un solo uso.',
                'Verifica el apriete en uniones críticas.',
            ],
        ],
        [
            'title' => '5. Corrosión y ambiente',
            'paragraphs' => [
                'La corrosión reduce la sección y puede provocar fallas silenciosas. En ambientes costeros, plantas químicas o cámaras frigoríficas, el acero zincado puede no ser suficiente. El acero inoxidable también tiene limitaciones: no todos los grados resisten cloruros, y puede generar corrosión galvánica al contacto con otros metales.',
                'Define el ambiente y la vida útil esperada. Si hay lavado frecuente, humedad, sal o químicos, revisa compatibilidad y mantenimiento. En instalaciones desmontables, considera pastas antiadherentes y evita mezclar materiales sin evaluación.',
            ],
            'bullets' => [
                'Define ambiente y vida útil.',
                'Elige recubrimiento o material compatible.',
                'Evita pares galvánicos sin evaluación.',
                'Planifica inspección y mantenimiento.',
            ],
        ],
        [
            'title' => '6. Cómo cotizar sin errores',
            'paragraphs' => [
                'Una cotización útil incluye: tipo de fijación, diámetro y paso, grado, longitud, rosca, recubrimiento, norma y cantidad. Si además indicas el uso y el sustrato, el proveedor puede proponer una alternativa equivalente y advertir incompatibilidades. Una foto del montaje ayuda más que diez códigos sin contexto.',
                'Para compras recurrentes, estandariza las familias y mantén un stock mínimo de los componentes críticos. OBRAVA puede consolidar el requerimiento, comparar alternativas y dejar trazabilidad de la especificación aprobada.',
            ],
            'bullets' => [
                'Incluye tipo, medida, grado, rosca y recubrimiento.',
                'Indica uso y sustrato.',
                'Adjunta foto o plano del montaje.',
                'Estandariza familias y stock crítico.',
            ],
        ],
    ],
    'faq' => [
        [
            'question' => '¿Puedo reemplazar un perno 8.8 por uno 10.9 sin cambiar nada más?',
            'answer' => 'No automáticamente. Un grado mayor resiste más, pero cambia la precarga, el torque y el comportamiento de la unión. Además, el componente más débil puede trasladarse a otra pieza. Consulta el cálculo o al fabricante antes de sustituir.',
        ],
        [
            'question' => '¿Sirve un anclaje químico en ladrillo hueco?',
            'answer' => 'Depende del sistema y de la evaluación del sustrato. Muchos anclajes químicos están diseñados para hormigón y no para albañilería hueca. Usa un producto específico para ese material y sigue las instrucciones de instalación.',
        ],
        [
            'question' => '¿Cómo sé qué torque aplicar?',
            'answer' => 'Con la tabla del fabricante para ese diámetro, grado y lubricación, y con una herramienta calibrada. El torque no se estima por “fuerza de mano”. En uniones críticas, el control debe quedar registrado.',
        ],
    ],
];
