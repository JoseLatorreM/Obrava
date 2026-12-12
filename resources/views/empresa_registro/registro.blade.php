@extends('layouts.app', ['seo' => $seo])

@section('content')
    <div class="bg-obrava-azul text-white py-10 border-b-4 border-obrava-amarillo">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">OBRAVA.CL · Portal Empresarial B2B</p>
            <h1 class="text-3xl font-extrabold text-white mt-1">Registro empresarial gratuito por RUT</h1>
            <p class="text-sm text-white/80 mt-2 max-w-2xl">
                Registra tu empresa para gestionar usuarios por departamento, enviar requerimientos por texto o Excel/PDF y habilitar precios B2B privados tras verificación comercial.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-10">
        <form method="POST" action="{{ route('empresa.registro.store') }}" class="rounded-[10px] border border-obrava-linea bg-white p-6 sm:p-8 space-y-6">
            @csrf

            @if ($errors->any())
                <div class="rounded-[8px] border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <p class="font-bold mb-1">Revisa los siguientes datos:</p>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                <h2 class="text-lg font-extrabold text-obrava-azul">1. Identificación tributaria de la empresa</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="rut" class="block text-xs font-bold text-obrava-azul mb-1">RUT Empresa *</label>
                        <input type="text" id="rut" name="rut" aria-invalid="{{ $errors->has('rut') ? 'true' : 'false' }}" aria-describedby="rut_error" required value="{{ old('rut') }}" placeholder="76.123.456-0"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm font-mono">
                        <x-field-error name="rut" />
                    </div>
                    <div>
                        <label for="business_name" class="block text-xs font-bold text-obrava-azul mb-1">Razón social *</label>
                        <input type="text" id="business_name" name="business_name" aria-invalid="{{ $errors->has('business_name') ? 'true' : 'false' }}" aria-describedby="business_name_error" required value="{{ old('business_name') }}"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        <x-field-error name="business_name" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="business_activity" class="block text-xs font-bold text-obrava-azul mb-1">Giro comercial *</label>
                        <input type="text" id="business_activity" name="business_activity" aria-invalid="{{ $errors->has('business_activity') ? 'true' : 'false' }}" aria-describedby="business_activity_error" required value="{{ old('business_activity') }}" placeholder="Construcción, ingeniería, manufactura, servicios..."
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        <x-field-error name="business_activity" />
                    </div>
                </div>
            </div>

            <div class="space-y-4 border-t border-obrava-linea pt-6">
                <h2 class="text-lg font-extrabold text-obrava-azul">2. Representante / Administrador de cuenta</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="contact_name" class="block text-xs font-bold text-obrava-azul mb-1">Nombre completo *</label>
                        <input type="text" id="contact_name" name="contact_name" aria-invalid="{{ $errors->has('contact_name') ? 'true' : 'false' }}" aria-describedby="contact_name_error" required value="{{ old('contact_name') }}"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        <x-field-error name="contact_name" />
                    </div>
                    <div>
                        <label for="contact_position" class="block text-xs font-bold text-obrava-azul mb-1">Cargo *</label>
                        <input type="text" id="contact_position" name="contact_position" aria-invalid="{{ $errors->has('contact_position') ? 'true' : 'false' }}" aria-describedby="contact_position_error" required value="{{ old('contact_position') }}" placeholder="Jefe de Compras / Bodega / Gerencia"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        <x-field-error name="contact_position" />
                    </div>
                    <div>
                        <label for="contact_email" class="block text-xs font-bold text-obrava-azul mb-1">Correo corporativo *</label>
                        <input type="email" id="contact_email" name="contact_email" aria-invalid="{{ $errors->has('contact_email') ? 'true' : 'false' }}" aria-describedby="contact_email_error" required value="{{ old('contact_email') }}"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        <x-field-error name="contact_email" />
                    </div>
                    <div>
                        <label for="contact_phone" class="block text-xs font-bold text-obrava-azul mb-1">Teléfono *</label>
                        <input type="text" id="contact_phone" name="contact_phone" aria-invalid="{{ $errors->has('contact_phone') ? 'true' : 'false' }}" aria-describedby="contact_phone_error" required value="{{ old('contact_phone') }}" placeholder="+56 9 ..."
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        <x-field-error name="contact_phone" />
                    </div>
                </div>
            </div>

            <div class="space-y-4 border-t border-obrava-linea pt-6">
                <h2 class="text-lg font-extrabold text-obrava-azul">3. Dirección de facturación y despacho</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="region" class="block text-xs font-bold text-obrava-azul mb-1">Región *</label>
                        <select id="region" name="region" aria-invalid="{{ $errors->has('region') ? 'true' : 'false' }}" aria-describedby="region_error" class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm bg-white">
                            <option value="RM" @selected(old('region', 'RM') === 'RM')>Región Metropolitana (RM)</option>
                            <option value="OTRA" @selected(old('region') === 'OTRA')>Otra región (cobertura sujeta a evaluación)</option>
                        </select>
                        <x-field-error name="region" />
                    </div>
                    <div>
                        <label for="commune" class="block text-xs font-bold text-obrava-azul mb-1">Comuna *</label>
                        <input type="text" id="commune" name="commune" aria-invalid="{{ $errors->has('commune') ? 'true' : 'false' }}" aria-describedby="commune_error" required value="{{ old('commune') }}"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        <x-field-error name="commune" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="billing_address" class="block text-xs font-bold text-obrava-azul mb-1">Dirección de facturación *</label>
                        <input type="text" id="billing_address" name="billing_address" aria-invalid="{{ $errors->has('billing_address') ? 'true' : 'false' }}" aria-describedby="billing_address_error" required value="{{ old('billing_address') }}"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        <x-field-error name="billing_address" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="dispatch_address" class="block text-xs font-bold text-obrava-azul mb-1">Dirección de despacho principal (opcional)</label>
                        <input type="text" id="dispatch_address" name="dispatch_address" aria-invalid="{{ $errors->has('dispatch_address') ? 'true' : 'false' }}" aria-describedby="dispatch_address_error" value="{{ old('dispatch_address') }}" placeholder="Si es distinta a facturación (ej. obra o bodega)"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        <x-field-error name="dispatch_address" />
                    </div>
                </div>
            </div>

            <div class="space-y-4 border-t border-obrava-linea pt-6">
                <h2 class="text-lg font-extrabold text-obrava-azul">4. Clave de acceso</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="block text-xs font-bold text-obrava-azul mb-1">Contraseña *</label>
                        <input type="password" id="password" name="password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="password_error" required class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        <x-field-error name="password" />
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-xs font-bold text-obrava-azul mb-1">Confirmar contraseña *</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}" aria-describedby="password_confirmation_error" required class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        <x-field-error name="password_confirmation" />
                    </div>
                </div>

                <p class="text-xs text-obrava-acero bg-obrava-superficie border border-obrava-linea rounded-[8px] p-3">
                    <strong>Nota comercial:</strong> El registro gratuito no concede línea de crédito automática. El crédito comercial requiere revisión de carpeta tributaria, disponibilidad de caja y cupo aprobado.
                </p>

                <label class="flex items-start gap-2.5 text-xs text-obrava-azul cursor-pointer">
                    <input type="checkbox" id="terms" name="terms" value="1" required aria-invalid="{{ $errors->has('terms') ? 'true' : 'false' }}" aria-describedby="terms_error" class="mt-0.5 rounded border-obrava-linea">
                    <span>Acepto los <a href="{{ route('legal.terminos') }}" target="_blank" class="underline font-bold">términos y condiciones</a> y la <a href="{{ route('legal.politicas') }}" target="_blank" class="underline font-bold">política de privacidad</a> de OBRAVA.CL.</span>
                </label>
                <x-field-error name="terms" />
            </div>

            <div class="pt-2">
                <x-button type="submit" variant="primary" size="lg">Registrar empresa</x-button>
            </div>
        </form>
    </div>
@endsection
