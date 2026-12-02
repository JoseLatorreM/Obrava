<?php

namespace App\Services\ProductSync\Connectors;

use App\Services\ProductSync\Contracts\ProductSourceConnector;

class MockConnector implements ProductSourceConnector
{
    /**
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        return [
            'ok' => true,
            'message' => 'Conexión de prueba (MockConnector) operativa. Listo para sincronizar catálogo de ejemplo.',
        ];
    }

    /**
     * @return array<int, array{external_id: string, name: string, parent_external_id?: ?string, description?: ?string}>
     */
    public function fetchCategories(): array
    {
        return [
            [
                'external_id' => 'cat-construccion',
                'name' => 'Construcción',
                'description' => 'Materiales estructurales, áridos, fijaciones y soluciones para obra gruesa y terminaciones industriales.',
            ],
            [
                'external_id' => 'cat-ferreteria',
                'name' => 'Ferretería Técnica',
                'description' => 'Herramientas eléctricas, manuales de alto desempeño, discos abrasivos y elementos de sujeción.',
            ],
            [
                'external_id' => 'cat-mineria',
                'name' => 'Minería e Industria',
                'description' => 'Insumos de alta exigencia para faenas mineras, mantención de planta y operaciones continuas.',
            ],
            [
                'external_id' => 'cat-maquinaria',
                'name' => 'Maquinaria y Equipos',
                'description' => 'Equipos de compactación, generación eléctrica, soldadura y bombeo industrial.',
            ],
            [
                'external_id' => 'cat-repuestos',
                'name' => 'Repuestos y Mantención',
                'description' => 'Filtros, rodamientos, correas, mangueras hidráulicas y componentes de recambio.',
            ],
            [
                'external_id' => 'cat-seguridad',
                'name' => 'Seguridad Industrial',
                'description' => 'EPP certificado, señalética de faena y protección en altura para operación segura.',
            ],
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, has_more: bool}
     */
    public function fetchProducts(int $page = 1): array
    {
        if ($page > 1) {
            return ['items' => [], 'has_more' => false];
        }

        return [
            'has_more' => false,
            'items' => [
                [
                    'external_id' => 'OBR-1001',
                    'sku' => 'FER-ROT-1500',
                    'name' => 'Rotomartillo Industrial SDS-Max 1500W',
                    'short_description' => 'Perforación y demolición de hormigón de alta exigencia con control de vibración.',
                    'description' => 'Rotomartillo eléctrico industrial SDS-Max diseñado para jornadas continuas en obra gruesa. Incluye maleta rígida de transporte, empuñadura auxiliar regulable y limitador de profundidad.',
                    'price' => 389900,
                    'stock' => 14,
                    'unit' => 'unidad',
                    'category_external_id' => 'cat-ferreteria',
                    'brand' => 'Makita',
                    'is_featured' => true,
                    'attributes' => [
                        ['name' => 'Potencia', 'value' => '1.500 W'],
                        ['name' => 'Energía de impacto', 'value' => '12,5 J'],
                        ['name' => 'Encastre', 'value' => 'SDS-Max'],
                        ['name' => 'Peso', 'value' => '8,2 kg'],
                    ],
                ],
                [
                    'external_id' => 'OBR-1002',
                    'sku' => 'MAQ-GEN-7500',
                    'name' => 'Generador Eléctrico Industrial 7.5 kVA Trifásico',
                    'short_description' => 'Respaldo energético para faenas sin red eléctrica, con partida eléctrica y chasis reforzado.',
                    'description' => 'Grupo electrógeno de 7.5 kVA con regulación automática de voltaje (AVR), estanque de 25 litros y protecciones térmicas integradas para herramientas y faenas de construcción.',
                    'price' => 1190000,
                    'stock' => 5,
                    'unit' => 'unidad',
                    'category_external_id' => 'cat-maquinaria',
                    'brand' => 'Honda Industrial',
                    'is_featured' => true,
                    'attributes' => [
                        ['name' => 'Potencia nominal', 'value' => '7,5 kVA'],
                        ['name' => 'Voltaje', 'value' => '220V / 380V'],
                        ['name' => 'Estanque', 'value' => '25 L'],
                        ['name' => 'Partida', 'value' => 'Eléctrica / Manual'],
                    ],
                ],
                [
                    'external_id' => 'OBR-1003',
                    'sku' => 'CON-ANC-M16',
                    'name' => 'Perno de Anclaje Expansivo Acero Inoxidable M16 x 150 mm (Caja 25 u.)',
                    'short_description' => 'Fijación estructural de alta carga en hormigón fisurado y no fisurado.',
                    'description' => 'Anclaje metálico de expansión controlada fabricado en acero inoxidable AISI 316, apto para ambientes húmedos, costeros o mineros con alta corrosión.',
                    'price' => 64900,
                    'stock' => 42,
                    'unit' => 'caja',
                    'category_external_id' => 'cat-construccion',
                    'brand' => 'Hilti',
                    'is_featured' => true,
                    'attributes' => [
                        ['name' => 'Diámetro', 'value' => 'M16'],
                        ['name' => 'Longitud', 'value' => '150 mm'],
                        ['name' => 'Material', 'value' => 'Acero Inoxidable AISI 316'],
                        ['name' => 'Presentación', 'value' => 'Caja x 25 unidades'],
                    ],
                ],
                [
                    'external_id' => 'OBR-1004',
                    'sku' => 'MIN-BOM-3HP',
                    'name' => 'Bomba Sumergible de Achique para Faena 3 HP',
                    'short_description' => 'Evacuación de aguas con sólidos en suspensión para excavaciones y minería.',
                    'description' => 'Bomba centrífuga sumergible con impulsor de hierro dúctil resistente a la abrasión, sello mecánico doble de carburo de silicio y descarga de 3 pulgadas.',
                    'price' => 749000,
                    'stock' => 6,
                    'unit' => 'unidad',
                    'category_external_id' => 'cat-mineria',
                    'brand' => 'Tsurumi',
                    'is_featured' => true,
                    'attributes' => [
                        ['name' => 'Potencia', 'value' => '3 HP (2,2 kW)'],
                        ['name' => 'Descarga', 'value' => '3 pulgadas'],
                        ['name' => 'Altura máxima', 'value' => '22 m'],
                        ['name' => 'Caudal máximo', 'value' => '750 L/min'],
                    ],
                ],
                [
                    'external_id' => 'OBR-1005',
                    'sku' => 'REP-FIL-HYD09',
                    'name' => 'Kit de Filtros Hidráulicos y Combustible para Retroexcavadora',
                    'short_description' => 'Set completo de mantención preventiva de 500 horas para maquinaria pesada.',
                    'description' => 'Incluye filtro hidráulico de retorno, filtro de aceite motor, filtro separador de agua y filtro de aire primario/secundario compatibles con equipos de movimiento de tierra.',
                    'price' => 148500,
                    'stock' => 19,
                    'unit' => 'kit',
                    'category_external_id' => 'cat-repuestos',
                    'brand' => 'Donaldson',
                    'is_featured' => false,
                    'attributes' => [
                        ['name' => 'Intervalo', 'value' => 'Mantención 500 hrs'],
                        ['name' => 'Componentes', 'value' => '5 filtros'],
                        ['name' => 'Aplicación', 'value' => 'Maquinaria pesada'],
                    ],
                ],
                [
                    'external_id' => 'OBR-1006',
                    'sku' => 'SEG-ARN-4A',
                    'name' => 'Arnés de Seguridad Multipropósito 4 Argollas Certificado',
                    'short_description' => 'Protección contra caídas para trabajo en altura, montaje estructural y faenas.',
                    'description' => 'Arnés de cuerpo completo con cinta poliéster de alta tenacidad, 4 argollas en D (dorsal, esternal y laterales) y hebillas de ajuste rápido.',
                    'price' => 52900,
                    'stock' => 35,
                    'unit' => 'unidad',
                    'category_external_id' => 'cat-seguridad',
                    'brand' => '3M Industrial',
                    'is_featured' => true,
                    'attributes' => [
                        ['name' => 'Puntos de anclaje', 'value' => '4 argollas en D'],
                        ['name' => 'Capacidad máxima', 'value' => '140 kg'],
                        ['name' => 'Norma', 'value' => 'NCh 1258 / ANSI Z359.11'],
                    ],
                ],
                [
                    'external_id' => 'OBR-1007',
                    'sku' => 'MAQ-SOL-250',
                    'name' => 'Soldadora Inverter Industrial MIG/MMA 250A',
                    'short_description' => 'Equipo multiproceso de ciclo de trabajo extendido para estructuras metálicas.',
                    'description' => 'Soldadora inverter con tecnología IGBT, pantalla digital de amperaje y alimentador de alambre integrado para rollos de hasta 15 kg.',
                    'price' => 549000,
                    'stock' => 8,
                    'unit' => 'unidad',
                    'category_external_id' => 'cat-maquinaria',
                    'brand' => 'Lincoln Electric',
                    'is_featured' => true,
                    'attributes' => [
                        ['name' => 'Corriente máxima', 'value' => '250 A'],
                        ['name' => 'Procesos', 'value' => 'MIG / MAG / MMA'],
                        ['name' => 'Ciclo de trabajo', 'value' => '60% a 250A'],
                    ],
                ],
                [
                    'external_id' => 'OBR-1008',
                    'sku' => 'FER-DIS-230',
                    'name' => 'Disco Diamantado Segmentado 9" (230 mm) Corte Hormigón',
                    'short_description' => 'Corte rápido en seco o húmedo para hormigón armado, bloques y pavimento.',
                    'description' => 'Disco diamantado soldado por láser con segmentos de 12 mm de altura para máxima vida útil en faenas intensivas.',
                    'price' => 28900,
                    'stock' => 80,
                    'unit' => 'unidad',
                    'category_external_id' => 'cat-ferreteria',
                    'brand' => 'Bosch Industrial',
                    'is_featured' => false,
                    'attributes' => [
                        ['name' => 'Diámetro', 'value' => '230 mm (9")'],
                        ['name' => 'Eje', 'value' => '22,23 mm'],
                        ['name' => 'Uso', 'value' => 'Seco / Húmedo'],
                    ],
                ],
                [
                    'external_id' => 'OBR-1009',
                    'sku' => 'CON-MEM-300',
                    'name' => 'Mortero Epóxico Estructural de Anclaje 300 ml',
                    'short_description' => 'Adhesivo químico bicomponente para fijación de barras roscadas y fierro estriado.',
                    'description' => 'Sistema de inyección epóxica de curado rápido y alta resistencia mecánica para anclajes estructurales en obra civil.',
                    'price' => 19500,
                    'stock' => 64,
                    'unit' => 'cartucho',
                    'category_external_id' => 'cat-construccion',
                    'brand' => 'Sika',
                    'is_featured' => false,
                    'attributes' => [
                        ['name' => 'Contenido', 'value' => '300 ml'],
                        ['name' => 'Base', 'value' => 'Resina epóxica bicomponente'],
                        ['name' => 'Aplicación', 'value' => 'Pistola calafatera estándar'],
                    ],
                ],
                [
                    'external_id' => 'OBR-1010',
                    'sku' => 'MIN-MAN-2P',
                    'name' => 'Manguera Hidráulica Alta Presión 2SN 1/2" (Rollo 20 m)',
                    'short_description' => 'Doble malla de acero trenzado para circuitos hidráulicos de maquinaria y planta.',
                    'description' => 'Manguera hidráulica norma SAE 100R2AT resistente a aceites minerales, abrasión externa y temperaturas de operación de -40 °C a +100 °C.',
                    'price' => 185000,
                    'stock' => 0,
                    'unit' => 'rollo',
                    'category_external_id' => 'cat-mineria',
                    'brand' => 'Parker',
                    'is_featured' => false,
                    'attributes' => [
                        ['name' => 'Norma', 'value' => 'SAE 100R2AT / EN 853 2SN'],
                        ['name' => 'Diámetro interior', 'value' => '1/2 pulgada'],
                        ['name' => 'Presión de trabajo', 'value' => '275 bar'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  array<int, string>  $externalIds
     * @return array<string, array{price?: int, stock?: ?int}>
     */
    public function fetchStockAndPrices(array $externalIds): array
    {
        $catalog = $this->fetchProducts(1)['items'];
        $result = [];

        foreach ($catalog as $item) {
            if (in_array($item['external_id'], $externalIds, true)) {
                $result[$item['external_id']] = [
                    'price' => (int) $item['price'],
                    'stock' => $item['stock'],
                ];
            }
        }

        return $result;
    }
}
