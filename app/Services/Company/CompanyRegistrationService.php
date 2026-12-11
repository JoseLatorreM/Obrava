<?php

namespace App\Services\Company;

use App\Enums\CompanyMemberRole;
use App\Enums\CompanyStatus;
use App\Enums\CustomerType;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Department;
use App\Models\Membership;
use App\Models\User;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\AuditLogger;
use App\Support\Rut;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Crea la empresa, su departamento inicial, el usuario administrador y la
 * membresía. Es la única implementación del registro B2B: la usan el
 * formulario web y la confirmación del registro iniciado por WhatsApp.
 */
class CompanyRegistrationService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, string $source = 'web'): User
    {
        $rutNorm = Rut::clean((string) ($data['rut'] ?? ''));
        $email = strtolower(trim((string) ($data['contact_email'] ?? '')));

        $this->ensureRutIsAvailable($rutNorm);
        $this->ensureEmailIsAvailable($email);

        $user = DB::transaction(function () use ($data, $rutNorm, $email, $source): User {
            $company = Company::create([
                'rut_norm' => $rutNorm,
                'rut_display' => Rut::format((string) $data['rut']),
                'business_name' => $data['business_name'],
                'business_activity' => $data['business_activity'],
                'status' => CompanyStatus::PendienteVerificacion,
                'contact_name' => $data['contact_name'],
                'contact_email' => $email,
                'contact_phone' => $data['contact_phone'],
                'contact_position' => $data['contact_position'],
                'billing_address' => $data['billing_address'],
                'dispatch_address' => $data['dispatch_address'] ?: $data['billing_address'],
                'region' => $data['region'],
                'commune' => $data['commune'],
                'payment_condition' => 'Contado / crédito no habilitado',
                'credit_enabled' => false,
                'terms_accepted_at' => now(),
            ]);

            $department = Department::create([
                'company_id' => $company->id,
                'name' => 'Administración / Compras',
                'code' => 'ADM',
                'is_active' => true,
            ]);

            $user = User::create([
                'name' => $data['contact_name'],
                'email' => $email,
                'password' => $data['password'],
                'role' => UserRole::Cliente,
                'customer_type' => CustomerType::Empresa,
                'rut' => $company->rut_display,
                'business_name' => $company->business_name,
                'business_activity' => $company->business_activity,
                'phone' => $data['contact_phone'],
                'position' => $data['contact_position'],
                'active_company_id' => $company->id,
            ]);

            Membership::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'department_id' => $department->id,
                'invited_email' => $user->email,
                'role' => CompanyMemberRole::AdministradorEmpresa,
                'can_view_prices' => true,
                'can_view_invoices' => true,
                'approval_limit' => null,
                'status' => 'activa',
                'accepted_at' => now(),
            ]);

            $this->audit->log(
                eventType: 'company.registered',
                auditable: $company,
                after: [
                    'rut_norm' => $rutNorm,
                    'status' => $company->status->value,
                    'source' => $source,
                ],
                companyId: $company->id,
                actorId: $user->id,
            );

            return $user;
        });

        app(AnalyticsRecorder::class)->record('sign_up', [
            'method' => $source,
        ], companyId: $user->active_company_id);

        return $user;
    }

    private function ensureRutIsAvailable(string $rutNorm): void
    {
        if (Company::where('rut_norm', $rutNorm)->exists()) {
            throw ValidationException::withMessages([
                'rut' => 'Este RUT empresarial ya registra una solicitud o cuenta en OBRAVA.CL. Si perteneces a esta empresa, solicita una invitación a su administrador o contáctanos.',
            ]);
        }
    }

    private function ensureEmailIsAvailable(string $email): void
    {
        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'contact_email' => 'Ese correo ya tiene una cuenta en OBRAVA.CL. Inicia sesión o usa otro correo corporativo.',
            ]);
        }
    }
}
