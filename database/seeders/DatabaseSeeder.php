<?php

namespace Database\Seeders;

use App\Enums\CompanyMemberRole;
use App\Enums\CompanyStatus;
use App\Enums\CustomerType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Company;
use App\Models\Department;
use App\Models\Membership;
use App\Models\Page;
use App\Models\PriceRule;
use App\Models\Supplier;
use App\Models\User;
use App\Services\SupplierImportPipeline;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@obrava.cl'],
            [
                'name' => 'Administrador OBRAVA.CL',
                'password' => 'password',
                'role' => UserRole::Admin,
                'customer_type' => CustomerType::Empresa,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'comercial@obrava.cl'],
            [
                'name' => 'Ejecutivo Comercial OBRAVA',
                'password' => 'password',
                'role' => UserRole::Comercial,
                'customer_type' => CustomerType::Empresa,
                'email_verified_at' => now(),
            ]
        );

        $company = Company::updateOrCreate(
            ['rut_norm' => '761234560'],
            [
                'rut_display' => '76.123.456-0',
                'business_name' => 'Constructora Demo SpA',
                'business_activity' => 'Construcción y obras civiles',
                'status' => CompanyStatus::Activa,
                'contact_name' => 'Martín P. (Demo)',
                'contact_email' => 'cliente@obrava.cl',
                'contact_phone' => '+56 9 8765 4321',
                'contact_position' => 'Jefe de Adquisiciones',
                'billing_address' => 'Av. Providencia 1200, Santiago',
                'dispatch_address' => 'Obra Demo Sector Norte, Quilicura',
                'region' => 'RM',
                'commune' => 'Santiago',
                'payment_condition' => 'Contado / crédito no habilitado',
                'credit_enabled' => false,
                'terms_accepted_at' => now(),
                'verified_at' => now(),
                'verified_by' => $admin->id,
            ]
        );

        $company->ensureSupplierProfile();

        $deptCompras = Department::updateOrCreate(
            ['company_id' => $company->id, 'name' => 'Compras'],
            ['code' => 'CMP', 'is_active' => true]
        );
        $deptBodega = Department::updateOrCreate(
            ['company_id' => $company->id, 'name' => 'Bodega'],
            ['code' => 'BOD', 'is_active' => true]
        );
        Department::updateOrCreate(
            ['company_id' => $company->id, 'name' => 'Finanzas'],
            ['code' => 'FIN', 'is_active' => true]
        );

        $cliente = User::updateOrCreate(
            ['email' => 'cliente@obrava.cl'],
            [
                'name' => 'Constructora Demo SpA',
                'password' => 'password',
                'role' => UserRole::Cliente,
                'customer_type' => CustomerType::Empresa,
                'rut' => '76.123.456-0',
                'business_name' => 'Constructora Demo SpA',
                'business_activity' => 'Construcción y obras civiles',
                'phone' => '+56 9 8765 4321',
                'active_company_id' => $company->id,
                'position' => 'Administrador Empresa',
                'email_verified_at' => now(),
            ]
        );

        Membership::updateOrCreate(
            ['company_id' => $company->id, 'user_id' => $cliente->id],
            [
                'department_id' => $deptCompras->id,
                'invited_email' => $cliente->email,
                'role' => CompanyMemberRole::AdministradorEmpresa,
                'can_view_prices' => true,
                'can_view_invoices' => true,
                'approval_limit' => null,
                'status' => 'activa',
                'accepted_at' => now(),
                'invited_by' => $admin->id,
            ]
        );

        $solicitante = User::updateOrCreate(
            ['email' => 'bodega@demo.cl'],
            [
                'name' => 'Camila R. (Bodega Demo)',
                'password' => 'password',
                'role' => UserRole::Cliente,
                'customer_type' => CustomerType::Empresa,
                'active_company_id' => $company->id,
                'position' => 'Jefa de Bodega',
                'email_verified_at' => now(),
            ]
        );

        Membership::updateOrCreate(
            ['company_id' => $company->id, 'user_id' => $solicitante->id],
            [
                'department_id' => $deptBodega->id,
                'invited_email' => $solicitante->email,
                'role' => CompanyMemberRole::Solicitante,
                'can_view_prices' => false,
                'can_view_invoices' => false,
                'approval_limit' => 0,
                'status' => 'activa',
                'accepted_at' => now(),
                'invited_by' => $cliente->id,
            ]
        );

        // 6 categorías oficiales del Manual y Prototipo Web V4.2
        $v42Categories = [
            ['name' => 'Herramientas', 'description' => 'Herramientas eléctricas, inalámbricas y manuales de desempeño industrial.'],
            ['name' => 'Seguridad y EPP', 'description' => 'Elementos de protección personal certificados, trabajo en altura y señalización de faena.'],
            ['name' => 'Pernos y fijaciones', 'description' => 'Anclajes estructurales, pernería de alta resistencia, barras roscadas y fijación química.'],
            ['name' => 'Consumibles', 'description' => 'Discos de corte y desbaste, electrodos, brocas, sellantes e insumos de alta rotación.'],
            ['name' => 'Materiales', 'description' => 'Materiales de obra gruesa, morteros técnicos, canalizaciones y suministros industriales.'],
            ['name' => 'Maquinaria', 'description' => 'Generadores, soldadoras, bombas de achique y equipos de apoyo en terreno.'],
        ];

        foreach ($v42Categories as $idx => $cat) {
            Category::updateOrCreate(
                ['name' => $cat['name']],
                [
                    'description' => $cat['description'],
                    'sort_order' => $idx + 1,
                    'is_active' => true,
                    'is_featured' => true,
                ]
            );
        }

        // Regla global demostrativa (20% margen bruto objetivo — marcada como base de staging)
        PriceRule::updateOrCreate(
            ['scope_type' => 'global', 'name' => 'Regla base demostrativa Staging (20%)'],
            [
                'version' => 1,
                'priority' => 100,
                'target_margin_percent' => 20.00,
                'discount_percent' => 0.00,
                'min_qty' => 1,
                'min_contribution_amount' => 5000,
                'min_contribution_percent' => 8.00,
                'is_active' => true,
                'approved_by' => $admin->id,
                'change_reason' => 'Fixture inicial de desarrollo P0 (sujeto a validación de Dirección).',
            ]
        );

        // Proveedores ficticios autorizados para fixture + prospectos bloqueados (§13.4)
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

        // Prospecto real mencionado en doc: registrado como pendiente técnico, NO publicado (§13.4)
        Supplier::updateOrCreate(
            ['code' => 'VILLAR-PEND'],
            [
                'name' => 'Hermanos Villar (Evaluación técnica pendiente)',
                'commercial_status' => 'contacto',
                'technical_status' => 'sin_conexion',
                'connector_driver' => 'rest',
                'is_authorized_for_publication' => false,
                'is_active' => false,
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

        $pages = [
            [
                'slug' => 'conocenos',
                'title' => 'OBRAVA.CL · Soluciones industriales',
                'meta_description' => 'OBRAVA.CL — Soluciones industriales. Tu aliado de abastecimiento empresarial B2B.',
                'content' => <<<'HTML'
<h2>Una marca que resuelve</h2>
<p><strong>OBRAVA.CL</strong> centraliza la oferta de proveedores industriales para empresas, constructoras, contratistas, industrias y bodegas. Buscamos, cotizamos y coordinamos requerimientos de herramientas, seguridad y EPP, pernos y fijaciones, consumibles, materiales y maquinaria. <strong>Tu aliado de abastecimiento.</strong></p>

<h2>Tres formas de abastecer a tu empresa</h2>
<ul>
    <li><strong>Marketplace B2B:</strong> catálogo técnico público, registro empresarial gratuito por RUT y precios privados para empresas verificadas.</li>
    <li><strong>Abastecimiento bajo requerimiento:</strong> envíanos tu listado en texto o Excel/CSV/PDF; consolidamos ofertas vigentes y gestionamos productos fuera de catálogo.</li>
    <li><strong>OBRAVA Empresas (Compras externalizadas):</strong> gestión profesional de adquisiciones bajo contrato, separando claramente el servicio de gestión de la facturación de mercaderías y terceros.</li>
</ul>
HTML,
            ],
            [
                'slug' => 'terminos-y-condiciones',
                'title' => 'Términos y condiciones comerciales',
                'meta_description' => 'Términos de uso, registro empresarial por RUT, cotizaciones y abastecimiento en OBRAVA.CL.',
                'content' => <<<'HTML'
<h2>1. Registro empresarial y acceso B2B</h2>
<p>El registro empresarial en <strong>OBRAVA.CL</strong> es gratuito y requiere un RUT válido y verificación comercial del representante. Solo las empresas en estado activo acceden a precios B2B privados según los permisos asignados a cada miembro.</p>

<h2>2. Cotizaciones, vigencia y revalidación</h2>
<p>Las cotizaciones emitidas son documentos comerciales versionados (distintos de un DTE) y están sujetas a la vigencia indicada en su PDF. El stock informado no constituye reserva automática; antes de confirmar un pedido se revalidan precio, disponibilidad y condiciones logísticas.</p>

<h2>3. Condiciones de pago y despacho</h2>
<p>El registro por RUT no concede línea de crédito automática. El crédito comercial requiere evaluación expresa de carpeta tributaria, disponibilidad de caja, cupo y plazo aprobados. La cobertura inicial de operación se concentra en la Región Metropolitana, sujeta a confirmación comercial.</p>
HTML,
            ],
            [
                'slug' => 'politicas',
                'title' => 'Políticas de privacidad, despacho y posventa',
                'meta_description' => 'Privacidad multiempresa, coordinación logística y devoluciones en OBRAVA.CL.',
                'content' => <<<'HTML'
<h2>1. Privacidad y aislamiento empresarial</h2>
<p>OBRAVA.CL mantiene aislada la información, usuarios, documentos y cotizaciones de cada empresa registrada, utilizando los datos únicamente para la operación comercial, logística y tributaria autorizada.</p>

<h2>2. Logística y despacho</h2>
<p>Priorizamos retiros consolidados y despachos coordinados según factibilidad y cobertura verificada. Los plazos de entrega informados son referenciales hasta la confirmación definitiva del pedido.</p>

<h2>3. Garantías e incidencias</h2>
<p>Cualquier entrega parcial, diferencia o garantía técnica se registra con trazabilidad asociada al folio del pedido a través de nuestro equipo comercial.</p>
HTML,
            ],
        ];

        foreach ($pages as $page) {
            Page::updateOrCreate(
                ['slug' => $page['slug']],
                array_merge($page, ['is_published' => true])
            );
        }
    }
}
