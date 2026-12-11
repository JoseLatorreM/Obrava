<?php

namespace Database\Seeders;

use App\Models\Supplier;
use App\Services\SupplierImportPipeline;
use Illuminate\Database\Seeder;

/**
 * Proveedores y productos ficticios para desarrollo local.
 *
 * DatabaseSeeder solo lo invoca en entorno local o con
 * OBRAVA_SEED_DEMO_CATALOG=true; nunca en producción.
 */
class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $provA = Supplier::updateOrCreate(
            ['code' => 'PROV-DEMO-A'],
            [
                'name' => 'Proveedor Industrial A (Fixture)',
                'commercial_status' => 'autorizado',
                'technical_status' => 'sandbox',
                'connector_driver' => 'mock',
                'ttl_minutes' => 1440,
                'stock_buffer' => 2,
                'pickup_cost_net' => 3800,
                'is_authorized_for_publication' => true,
                'is_active' => true,
            ]
        );

        $provB = Supplier::updateOrCreate(
            ['code' => 'PROV-DEMO-B'],
            [
                'name' => 'Proveedor Industrial B (Fixture)',
                'commercial_status' => 'autorizado',
                'technical_status' => 'sandbox',
                'connector_driver' => 'mock',
                'ttl_minutes' => 1440,
                'stock_buffer' => 0,
                'pickup_cost_net' => 0,
                'is_authorized_for_publication' => true,
                'is_active' => true,
            ]
        );

        $pipeline = app(SupplierImportPipeline::class);

        $pipeline->importBatch($provA, [
            [
                'external_sku' => 'PA-EPP-001',
                'name' => 'Casco de seguridad dieléctrico con arnés ratchet',
                'brand' => 'Serie Técnica Demo',
                'mpn' => 'EPP-001',
                'category' => 'Seguridad y EPP',
                'unit' => 'unidad',
                'net_cost' => 6000,
                'stock_qty' => 45,
                'lead_time_days' => 1,
                'is_featured' => true,
                'short_description' => 'Protección craneal industrial con ajuste rápido para obra y faena.',
                'attributes' => [
                    ['name' => 'Clase', 'value' => 'Tipo I Clase E'],
                    ['name' => 'Ajuste', 'value' => 'Ratchet regulable'],
                ],
            ],
            [
                'external_sku' => 'PA-EPP-002',
                'name' => 'Guante anticorte nivel 5 palma nitrilo',
                'brand' => 'Serie Técnica Demo',
                'mpn' => 'EPP-002',
                'category' => 'Seguridad y EPP',
                'unit' => 'par',
                'net_cost' => 3600,
                'stock_qty' => 120,
                'lead_time_days' => 1,
                'is_featured' => true,
                'short_description' => 'Agarre en superficies secas o aceitosas y alta resistencia mecánica.',
                'attributes' => [
                    ['name' => 'Resistencia corte', 'value' => 'Nivel C / EN 388'],
                    ['name' => 'Recubrimiento', 'value' => 'Nitrilo arenoso'],
                ],
            ],
            [
                'external_sku' => 'PA-HER-003',
                'name' => 'Rotomartillo industrial SDS-Plus 800W',
                'brand' => 'Serie Técnica Demo',
                'mpn' => 'HER-003',
                'category' => 'Herramientas',
                'unit' => 'unidad',
                'net_cost' => 68000,
                'stock_qty' => 14,
                'lead_time_days' => 2,
                'is_featured' => true,
                'short_description' => 'Perforación en hormigón, albañilería y acero para montaje continuo.',
                'attributes' => [
                    ['name' => 'Potencia', 'value' => '800 W'],
                    ['name' => 'Encastre', 'value' => 'SDS-Plus'],
                ],
            ],
            [
                'external_sku' => 'PA-FIJ-004',
                'name' => 'Perno de anclaje mecánico M12 x 110 mm (Caja 50 u.)',
                'brand' => 'Serie Técnica Demo',
                'mpn' => 'FIJ-004',
                'category' => 'Pernos y fijaciones',
                'unit' => 'caja',
                'net_cost' => 34000,
                'stock_qty' => 30,
                'lead_time_days' => 1,
                'is_featured' => true,
                'short_description' => 'Fijación estructural para placas base, soportación y montaje industrial.',
            ],
            [
                'external_sku' => 'PA-CON-005',
                'name' => 'Disco de corte fino acero inoxidable 4.5" (Pack 25 u.)',
                'brand' => 'Serie Técnica Demo',
                'mpn' => 'CON-005',
                'category' => 'Consumibles',
                'unit' => 'caja',
                'net_cost' => 18000,
                'stock_qty' => 60,
                'lead_time_days' => 1,
                'is_featured' => true,
                'short_description' => 'Corte limpio de perfiles y tuberías con baja rebaba.',
            ],
            [
                'external_sku' => 'PA-MAT-006',
                'name' => 'Mortero de nivelación y anclaje Grout 25 kg',
                'brand' => 'Serie Técnica Demo',
                'mpn' => 'MAT-006',
                'category' => 'Materiales',
                'unit' => 'unidad',
                'net_cost' => 14500,
                'stock_qty' => 40,
                'lead_time_days' => 2,
                'is_featured' => true,
                'short_description' => 'Mortero cementicio sin retracción de alta resistencia inicial.',
            ],
            [
                'external_sku' => 'PA-MAQ-007',
                'name' => 'Soldadora inverter industrial MMA/TIG 200A',
                'brand' => 'Serie Técnica Demo',
                'mpn' => 'MAQ-007',
                'category' => 'Maquinaria',
                'unit' => 'unidad',
                'net_cost' => 160000,
                'stock_qty' => 8,
                'lead_time_days' => 2,
                'is_featured' => true,
                'short_description' => 'Equipo compacto de ciclo extendido para terreno y maestranza.',
            ],
        ]);

        // Segunda oferta real para EPP-001 (permite probar el comparador de ofertas AC04)
        $pipeline->importBatch($provB, [
            [
                'external_sku' => 'PB-EPP-001',
                'name' => 'Casco de seguridad dieléctrico con arnés ratchet',
                'brand' => 'Serie Técnica Demo',
                'mpn' => 'EPP-001',
                'category' => 'Seguridad y EPP',
                'unit' => 'unidad',
                'net_cost' => 6350,
                'stock_qty' => 50,
                'lead_time_days' => 2,
            ],
        ]);
    }
}
