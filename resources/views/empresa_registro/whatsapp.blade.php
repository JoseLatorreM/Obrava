@extends('layouts.app', ['seo' => $seo])

@section('content')
    <div class="bg-obrava-azul text-white py-10 border-b-4 border-obrava-amarillo">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">OBRAVA.CL · Registro iniciado por WhatsApp</p>
            <h1 class="text-3xl font-extrabold text-white mt-1">Confirma el registro de tu empresa</h1>
            <p class="text-sm text-white/80 mt-2 max-w-2xl">
                Revisa los datos que enviaste a BRAVO. Al confirmar, defines tu contraseña y aceptas los términos y la política de privacidad.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 py-10 space-y-6">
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

        <div class="rounded-[10px] border border-obrava-linea bg-white p-6 sm:p-8 space-y-5">
            <h2 class="text-lg font-extrabold text-obrava-azul">Datos de la empresa</h2>

            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                <div>
                    <dt class="text-xs font-bold text-obrava-acero uppercase">RUT</dt>
                    <dd class="font-mono text-obrava-azul">{{ $draft->rut_display }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold text-obrava-acero uppercase">Razón social</dt>
                    <dd class="text-obrava-azul">{{ $draft->business_name }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-bold text-obrava-acero uppercase">Giro</dt>
                    <dd class="text-obrava-azul">{{ $draft->business_activity }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold text-obrava-acero uppercase">Contacto</dt>
                    <dd class="text-obrava-azul">{{ $draft->contact_name }} · {{ $draft->contact_position }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold text-obrava-acero uppercase">Correo</dt>
                    <dd class="text-obrava-azul">{{ $draft->contact_email }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold text-obrava-acero uppercase">Teléfono</dt>
                    <dd class="text-obrava-azul">{{ $draft->contact_phone }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold text-obrava-acero uppercase">Región / comuna</dt>
                    <dd class="text-obrava-azul">{{ $draft->region }} · {{ $draft->commune }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-bold text-obrava-acero uppercase">Dirección de facturación</dt>
                    <dd class="text-obrava-azul">{{ $draft->billing_address }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-bold text-obrava-acero uppercase">Dirección de despacho</dt>
                    <dd class="text-obrava-azul">{{ $draft->dispatch_address ?: $draft->billing_address }}</dd>
                </div>
            </dl>

            @if ($expired)
                <div class="rounded-[8px] border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    Este enlace venció. Vuelve a WhatsApp y escribe <strong>REGISTRAR</strong> para generar uno nuevo,
                    o completa el formulario web en
                    <a href="{{ route('empresa.registro') }}" class="underline font-bold">registro de empresa</a>.
                </div>
            @else
                <form method="POST" action="{{ route('empresa.registro.whatsapp.store', ['token' => $draft->token]) }}" class="space-y-5 border-t border-obrava-linea pt-5">
                    @csrf

                    <h2 class="text-lg font-extrabold text-obrava-azul">Clave de acceso y aceptación</h2>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="block text-xs font-bold text-obrava-azul mb-1">Contraseña *</label>
                            <input id="password" type="password" name="password" required autocomplete="new-password"
                                   class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold text-obrava-azul mb-1">Confirmar contraseña *</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                                   class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                        </div>
                    </div>

                    <p class="text-xs text-obrava-acero bg-obrava-superficie border border-obrava-linea rounded-[8px] p-3">
                        <strong>Nota comercial:</strong> el registro gratuito no concede línea de crédito automática.
                        El crédito requiere revisión de carpeta tributaria y cupo aprobado.
                    </p>

                    <label class="flex items-start gap-2.5 text-xs text-obrava-azul cursor-pointer">
                        <input type="checkbox" name="terms" value="1" required class="mt-0.5 rounded border-obrava-linea">
                        <span>
                            Acepto los <a href="{{ route('legal.terminos') }}" target="_blank" class="underline font-bold">términos y condiciones</a>
                            y la <a href="{{ route('legal.politicas') }}" target="_blank" class="underline font-bold">política de privacidad</a> de OBRAVA.CL.
                        </span>
                    </label>

                    <x-button type="submit" variant="primary" size="lg">Confirmar registro</x-button>
                </form>
            @endif

            <p class="text-xs text-obrava-acero">
                ¿Datos incorrectos? Vuelve a WhatsApp, escribe <strong>CANCELAR</strong> y comienza de nuevo con BRAVO.
            </p>
        </div>
    </div>
@endsection
