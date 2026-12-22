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

        // 8 raíces de la taxonomía pública (config/taxonomy.php)
        $v42Categories = [
            ['slug' => 'herramientas', 'name' => 'Herramientas', 'description' => 'Herramientas eléctricas, inalámbricas y manuales de desempeño industrial.'],
            ['slug' => 'seguridad-y-epp', 'name' => 'Seguridad y EPP', 'description' => 'Elementos de protección personal certificados, trabajo en altura y señalización de faena.'],
            ['slug' => 'pernos-y-fijaciones', 'name' => 'Pernos y fijaciones', 'description' => 'Anclajes estructurales, pernería de alta resistencia, barras roscadas y fijación química.'],
            ['slug' => 'consumibles', 'name' => 'Consumibles', 'description' => 'Discos de corte y desbaste, electrodos, brocas, sellantes e insumos de alta rotación.'],
            ['slug' => 'materiales', 'name' => 'Materiales', 'description' => 'Materiales de obra gruesa, morteros técnicos, canalizaciones y suministros industriales.'],
            ['slug' => 'maquinaria-y-equipos', 'name' => 'Maquinaria y equipos', 'description' => 'Generadores, soldadoras, bombas de achique y equipos de apoyo en terreno.'],
            ['slug' => 'ferreteria-y-accesorios', 'name' => 'Ferretería y accesorios', 'description' => 'Abrazaderas, cadenas, cables, mangueras y fittings para montaje y mantención.'],
            ['slug' => 'insumos-de-faena', 'name' => 'Insumos de faena', 'description' => 'Aseo industrial, vestuario, señalización y botiquín para obras y plantas.'],
        ];

        foreach ($v42Categories as $idx => $cat) {
            Category::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'parent_id' => null,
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

        // Los proveedores y productos ficticios solo se siembran en desarrollo
        // local o con OBRAVA_SEED_DEMO_CATALOG=true; nunca en producción.
        if ($this->shouldSeedDemoCatalog()) {
            $this->call(DemoCatalogSeeder::class);
        }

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

        $pages = [
            [
                'slug' => 'conocenos',
                'title' => 'Conócenos — OBRAVA.CL',
                'meta_description' => 'OBRAVA.CL es abastecimiento industrial B2B para empresas. Tu operación no se detiene. Nosotros tampoco.',
                'content' => <<<'HTML'
<h2>Una marca que resuelve</h2>
<p><strong>OBRAVA.CL</strong> centraliza la oferta de proveedores industriales para empresas, constructoras, contratistas, industrias y bodegas. Buscamos, cotizamos y coordinamos requerimientos de herramientas, seguridad y EPP, pernos y fijaciones, consumibles, materiales y maquinaria. <strong>Tu operación no se detiene. Nosotros tampoco.</strong></p>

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

    /**
     * El catálogo demo no debe sembrarse en producción: solo entorno local o
     * una activación explícita por variable de entorno.
     */
    private function shouldSeedDemoCatalog(): bool
    {
        $flag = config('obrava.seed.demo_catalog');

        return $flag === null ? app()->environment(['local', 'testing']) : (bool) $flag;
    }
}
