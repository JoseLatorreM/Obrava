<?php

namespace App\Http\Controllers;

use App\Models\CompanyRegistrationDraft;
use App\Services\Company\CompanyRegistrationService;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Confirmación web del registro iniciado por BRAVO en WhatsApp.
 *
 * La empresa se crea recién aquí, cuando la persona define su contraseña y
 * acepta los términos y la política de privacidad.
 */
class WhatsAppRegistrationController extends Controller
{
    public function show(string $token): View|RedirectResponse
    {
        $draft = CompanyRegistrationDraft::where('token', $token)->firstOrFail();

        if ($draft->status === CompanyRegistrationDraft::STATUS_CONSUMED) {
            return redirect()->route('login')
                ->with('status', 'Este registro ya fue confirmado. Inicia sesión con tu correo y contraseña.');
        }

        return view('empresa_registro.whatsapp', [
            'draft' => $draft,
            'expired' => ! $draft->isUsable(),
            'seo' => [
                'title' => 'Confirma el registro de tu empresa',
                'description' => 'Revisa los datos enviados por WhatsApp, define tu contraseña y acepta los términos para activar la cuenta empresarial en OBRAVA.CL.',
                'canonical' => route('empresa.registro.whatsapp', ['token' => $draft->token]),
                'robots' => 'noindex,follow',
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Registro de empresa', 'url' => route('empresa.registro')],
                ]),
            ],
        ]);
    }

    public function store(Request $request, string $token, CompanyRegistrationService $registrations): RedirectResponse
    {
        abort_unless(config('obrava.preview.company_registration_enabled', false), 403, 'El registro abierto se encuentra temporalmente deshabilitado.');

        $draft = CompanyRegistrationDraft::where('token', $token)->firstOrFail();

        if (! $draft->isUsable()) {
            return back()->withErrors(['token' => 'El enlace de registro expiró. Vuelve a WhatsApp y escribe REGISTRAR para generar uno nuevo.']);
        }

        if (! $draft->isComplete()) {
            return back()->withErrors(['token' => 'Faltan datos en el registro. Vuelve a WhatsApp y escribe CANCELAR para comenzar de nuevo.']);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
        ]);

        try {
            $user = $registrations->register([
                'rut' => (string) $draft->rut_display,
                'business_name' => (string) $draft->business_name,
                'business_activity' => (string) $draft->business_activity,
                'contact_name' => (string) $draft->contact_name,
                'contact_position' => (string) $draft->contact_position,
                'contact_email' => (string) $draft->contact_email,
                'contact_phone' => (string) $draft->contact_phone,
                'region' => (string) $draft->region,
                'commune' => (string) $draft->commune,
                'billing_address' => (string) $draft->billing_address,
                'dispatch_address' => $draft->dispatch_address ?: $draft->billing_address,
                'password' => $validated['password'],
            ], 'whatsapp');
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        $draft->update([
            'status' => CompanyRegistrationDraft::STATUS_CONSUMED,
            'consumed_at' => now(),
        ]);

        Auth::login($user);

        return redirect()->route('portal.resumen')
            ->with('status', 'Solicitud empresarial registrada desde WhatsApp. Tu cuenta queda en verificación comercial para habilitar precios B2B privados; ya puedes enviar requerimientos de cotización.');
    }
}
