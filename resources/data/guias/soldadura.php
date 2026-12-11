<?php

return [
    'intro' => [
        'El consumible de soldadura se elige por el proceso, el material base y la posición. Un electrodo para acero al carbono no es el mismo que uno para inoxidable, y un alambre MIG para una aplicación no siempre sirve para otra. Comprar por precio sin revisar compatibilidad termina en porosidad, falta de fusión o retrabajo.',
        'Esta guía resume las decisiones clave en electrodos, MIG y TIG, y los datos que debes llevar a la cotización. La ficha del fabricante y el procedimiento de soldadura calificado siempre prevalecen.',
    ],
    'sections' => [
        [
            'title' => '1. Proceso y material base',
            'paragraphs' => [
                'El primer dato es el proceso: electrodo revestido (SMAW), alambre sólido o tubular (MIG/MAG), o TIG. El segundo es el material base: acero al carbono, inoxidable, aluminio u otro. La combinación define la familia de consumible y el gas de protección.',
                'No mezcles consumibles entre procesos. Un alambre para MIG no se usa en TIG, y un electrodo para acero al carbono no repara una pieza de inoxidable sin evaluación. Si el material es desconocido, identifícalo antes de soldar; una chispa o una etiqueta pueden evitar un problema mayor.',
            ],
            'bullets' => [
                'Proceso: SMAW, MIG/MAG o TIG.',
                'Material base y espesor.',
                'Posición de soldadura.',
                'Gas o protección requerida.',
            ],
        ],
        [
            'title' => '2. Electrodos revestidos',
            'paragraphs' => [
                'En electrodos, el revestimiento protege el arco y aporta elementos que estabilizan la soldadura. La clasificación (por ejemplo E6013 o E7018) indica resistencia, posición y tipo de corriente. No todos sirven para la misma polaridad ni para la misma humedad de almacenamiento.',
                'Los electrodos hiposcópicos o de bajo hidrógeno requieren almacenamiento y secado controlados. Un electrodo húmedo puede generar porosidad y fisuras. Antes de comprar por volumen, revisa la ficha, la fecha y las condiciones de almacenamiento.',
            ],
            'bullets' => [
                'Revisa clasificación y posición.',
                'Confirma polaridad y corriente.',
                'Controla humedad y secado.',
                'No uses electrodos con revestimiento dañado.',
            ],
        ],
        [
            'title' => '3. MIG/MAG: alambre y gas',
            'paragraphs' => [
                'El alambre MIG/MAG debe coincidir con el material base y el gas. Para acero al carbono se usan mezclas de argón y CO2; para inoxidable, mezclas con mayor contenido de argón y a veces helio; para aluminio, argón puro. Un gas inadecuado cambia la transferencia y la calidad.',
                'El diámetro del alambre y la velocidad de avance afectan la penetración y el acabado. Revisa el rango de amperaje del alambre y la boquilla. El alambre debe estar limpio y seco; la humedad y el óxido generan porosidad y atascos.',
            ],
            'bullets' => [
                'Alambre compatible con el material.',
                'Gas de protección correcto.',
                'Diámetro y velocidad según espesor.',
                'Almacenamiento seco y limpio.',
            ],
        ],
        [
            'title' => '4. TIG y electrodo de tungsteno',
            'paragraphs' => [
                'En TIG, el electrodo de tungsteno no se consume, pero su tipo y diámetro afectan el arco. El torio, cerio o lantano tienen comportamientos distintos y consideraciones de seguridad. El gas de protección suele ser argón, y la limpieza de la pieza es crítica.',
                'La varilla de aporte se elige por compatibilidad con el material. La corriente y la polaridad dependen del proceso y del espesor. En aluminio, la limpieza y el tipo de corriente son especialmente importantes para evitar óxido y porosidad.',
            ],
            'bullets' => [
                'Tungsteno según aplicación y corriente.',
                'Argón como protección habitual.',
                'Varilla compatible con el material.',
                'Limpieza extrema de la pieza.',
            ],
        ],
        [
            'title' => '5. Parámetros, posición y preparación',
            'paragraphs' => [
                'Amperaje, voltaje, velocidad y caudal de gas se ajustan según el procedimiento. Soldar fuera de posición sin ajustar los parámetros produce falta de fusión o mordeduras. La preparación de la junta (limpieza, bisel, separación) es tan importante como el consumible.',
                'En acero inoxidable, evita contaminación con herramientas de acero al carbono. En aluminio, usa cepillos y discos dedicados. Si la pieza tiene pintura, aceite o galvanizado, elimínalo antes de soldar y considera la ventilación por humos.',
            ],
            'bullets' => [
                'Ajusta parámetros según procedimiento.',
                'Prepara y limpia la junta.',
                'Separa herramientas por material.',
                'Ventila humos y usa EPP adecuado.',
            ],
        ],
        [
            'title' => '6. Cómo cotizar consumibles',
            'paragraphs' => [
                'Incluye proceso, material, espesor, posición, consumible actual y cantidad. Si tienes la ficha o una foto de la etiqueta, mejor: permite comparar equivalentes. Indica también el gas y el diámetro de alambre si aplica.',
                'Para consumo recurrente, estandariza por familia y mantén stock de seguridad. Un cambio de marca o de clasificación puede cambiar el comportamiento del arco; prueba antes de cambiar toda la producción. OBRAVA puede consolidar el requerimiento y cotizar alternativas compatibles.',
            ],
            'bullets' => [
                'Proceso, material y espesor.',
                'Consumible actual o etiqueta.',
                'Gas y diámetro si aplica.',
                'Cantidad y frecuencia de consumo.',
            ],
        ],
    ],
    'faq' => [
        [
            'question' => '¿Puedo usar un electrodo para inoxidable en acero al carbono?',
            'answer' => 'Técnicamente puede soldar, pero el depósito y las propiedades no serán las de un consumible para acero al carbono. Puede afectar resistencia, corrosión y acabado. Usa el consumible especificado para el material y el procedimiento.',
        ],
        [
            'question' => '¿Por qué aparecen poros en la soldadura MIG?',
            'answer' => 'Las causas comunes son gas inadecuado o caudal insuficiente, alambre húmedo u oxidado, pieza sucia o viento que dispersa la protección. Revisa gas, consumible y preparación antes de cambiar parámetros al azar.',
        ],
        [
            'question' => '¿Qué diferencia hay entre MIG y MAG?',
            'answer' => 'Ambos usan alambre continuo, pero el gas de protección cambia: MIG usa gas inerte (argón o helio) y MAG usa gas activo o mezclas con CO2. La elección depende del material y del proceso. En la práctica, muchas personas llaman MIG a ambos.',
        ],
    ],
];
