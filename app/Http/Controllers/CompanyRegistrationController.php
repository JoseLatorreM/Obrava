<?php

namespace App\Http\Controllers;

use App\Enums\CustomerType;
use App\Enums\UserRole;
use App\Models\Membership;
use App\Models\User;
use App\Rules\ValidRut;
use App\Services\AuditLogger;
use App\Services\Company\CompanyRegistrationService;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class CompanyRegistrationController extends Controller
{
    public function create(): View
    {
        if (! config('obrava.preview.company_registration_enabled', false)) {
            return view('empresa_registro.cerrado', [
                'seo' => [
                    'title' => 'Acceso empresas por invitación',
                    'description' => 'El registro abierto de empresas está temporalmente cerrado. Solicita acceso o contáctanos para habilitar tu cuenta B2B.',
                    'canonical' => route('empresa.registro'),
                ],
            ]);
        }

        return view('empresa_registro.registro', [
            'seo' => [
                'title' => 'Registro empresarial B2B por RUT',
                'description' => 'Registra tu empresa con RUT y accede a precios B2B, cotizaciones formales, facturación electrónica y despacho coordinado en Chile.',
                'canonical' => route('empresa.registro'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Registro de empresa', 'url' => route('empresa.registro')],
                ]),
            ],
        ]);
    }

    /**
     * RF-01: B2B company registration by normalized RUT.
     * Prevents duplicate company creation and never leaks existing company data (AC01).
     */
    public function store(Request $request, CompanyRegistrationService $registrations): RedirectResponse
    {
        abort_unless(config('obrava.preview.company_registration_enabled', false), 403, 'El registro abierto se encuentra temporalmente deshabilitado.');
        $validated = $request->validate([
            'rut' => ['required', 'string', 'max:15', new ValidRut],
            'business_name' => ['required', 'string', 'max:255'],
            'business_activity' => ['required', 'string', 'max:255'],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_position' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'region' => ['required', 'string', 'max:60'],
            'commune' => ['required', 'string', 'max:120'],
            'billing_address' => ['required', 'string', 'max:500'],
            'dispatch_address' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
        ]);

        $validated['dispatch_address'] = $validated['dispatch_address'] ?? null;

        try {
            $user = $registrations->register($validated, 'web');
        } catch (ValidationException $exception) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors($exception->errors());
        }

        Auth::login($user);

        return redirect()->route('portal.resumen')
            ->with('status', 'Solicitud empresarial registrada. Tu cuenta está en verificación comercial para habilitar precios B2B privados; ya puedes enviar requerimientos de cotización.');
    }

    public function showInvitation(string $token): View
    {
        $membership = Membership::where('invitation_token', $token)->with('company')->first();

        if (! $membership || ! $membership->isInvitationValid()) {
            abort(404);
        }

        return view('empresa_registro.invitacion', [
            'membership' => $membership,
            'token' => $token,
        ]);
    }

    public function acceptInvitation(Request $request, string $token, AuditLogger $audit): RedirectResponse
    {
        $membership = Membership::where('invitation_token', $token)->with('company')->first();

        if (! $membership || ! $membership->isInvitationValid()) {
            abort(404);
        }

        $existingUser = User::where('email', strtolower($membership->invited_email))->first();

        $validated = $request->validate([
            'name' => [$existingUser ? 'nullable' : 'required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$existingUser ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($membership, $existingUser, $validated, $audit): User {
            $user = $existingUser ?? User::create([
                'name' => $validated['name'],
                'email' => strtolower($membership->invited_email),
                'password' => Hash::make((string) $validated['password']),
                'role' => UserRole::Cliente,
                'customer_type' => CustomerType::Empresa,
                'phone' => $validated['phone'] ?? null,
                'active_company_id' => $membership->company_id,
            ]);

            $user->update(['active_company_id' => $membership->company_id]);

            $membership->update([
                'user_id' => $user->id,
                'status' => 'activa',
                'invitation_token' => null,
                'accepted_at' => now(),
            ]);

            $audit->log(
                eventType: 'membership.accepted',
                auditable: $membership,
                after: ['user_id' => $user->id, 'role' => $membership->role->value],
                companyId: $membership->company_id,
                actorId: $user->id,
            );

            return $user;
        });

        Auth::login($user);

        return redirect()->route('portal.resumen')
            ->with('status', "Te uniste a {$membership->company->business_name}.");
    }
}
