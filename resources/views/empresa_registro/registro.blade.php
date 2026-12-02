@extends('layouts.app', ['title' => 'Registro empresarial B2B por RUT'])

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
                <div class="rounded-[8px] border border-red-200 bg-red-50 p-4 text-sm text-red-800">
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
                        <label class="block text-xs font-bold text-obrava-azul mb-1">RUT Empresa *</label>
                        <input type="text" name="rut" required value="{{ old('rut') }}" placeholder="76.123.456-0"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Razón social *</label>
                        <input type="text" name="business_name" required value="{{ old('business_name') }}"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Giro comercial *</label>
                        <input type="text" name="business_activity" required value="{{ old('business_activity') }}" placeholder="Construcción, ingeniería, manufactura, servicios..."
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                    </div>
                </div>
            </div>

            <div class="space-y-4 border-t border-obrava-linea pt-6">
                <h2 class="text-lg font-extrabold text-obrava-azul">2. Representante / Administrador de cuenta</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Nombre completo *</label>
                        <input type="text" name="contact_name" required value="{{ old('contact_name') }}"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Cargo *</label>
                        <input type="text" name="contact_position" required value="{{ old('contact_position') }}" placeholder="Jefe de Compras / Bodega / Gerencia"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Correo corporativo *</label>
                        <input type="email" name="contact_email" required value="{{ old('contact_email') }}"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Teléfono *</label>
                        <input type="text" name="contact_phone" required value="{{ old('contact_phone') }}" placeholder="+56 9 ..."
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                    </div>
                </div>
            </div>

            <div class="space-y-4 border-t border-obrava-linea pt-6">
                <h2 class="text-lg font-extrabold text-obrava-azul">3. Dirección de facturación y despacho</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Región *</label>
                        <select name="region" class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm bg-white">
                            <option value="RM" @selected(old('region', 'RM') === 'RM')>Región Metropolitana (RM)</option>
                            <option value="OTRA" @selected(old('region') === 'OTRA')>Otra región (cobertura sujeta a evaluación)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Comuna *</label>
                        <input type="text" name="commune" required value="{{ old('commune') }}"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Dirección de facturación *</label>
                        <input type="text" name="billing_address" required value="{{ old('billing_address') }}"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Dirección de despacho principal (opcional)</label>
                        <input type="text" name="dispatch_address" value="{{ old('dispatch_address') }}" placeholder="Si es distinta a facturación (ej. obra o bodega)"
                               class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                    </div>
                </div>
            </div>

            <div class="space-y-4 border-t border-obrava-linea pt-6">
                <h2 class="text-lg font-extrabold text-obrava-azul">4. Clave de acceso</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Contraseña *</label>
                        <input type="password" name="password" required class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Confirmar contraseña *</label>
                        <input type="password" name="password_confirmation" required class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <p class="text-xs text-obrava-acero bg-obrava-superficie border border-obrava-linea rounded-[8px] p-3">
                    <strong>Nota comercial:</strong> El registro gratuito no concede línea de crédito automática. El crédito comercial requiere revisión de carpeta tributaria, disponibilidad de caja y cupo aprobado.
                </p>

                <label class="flex items-start gap-2.5 text-xs text-obrava-azul cursor-pointer">
                    <input type="checkbox" name="terms" value="1" required class="mt-0.5 rounded border-obrava-linea">
                    <span>Acepto los <a href="{{ route('legal.terminos') }}" target="_blank" class="underline font-bold">términos y condiciones</a> y la <a href="{{ route('legal.politicas') }}" target="_blank" class="underline font-bold">política de privacidad</a> de OBRAVA.CL.</span>
                </label>
            </div>

            <div class="pt-2">
                <x-button type="submit" variant="primary" size="lg">Registrar empresa</x-button>
            </div>
        </form>
    </div>
@endsection
