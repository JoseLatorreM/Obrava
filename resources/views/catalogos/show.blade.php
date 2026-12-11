@extends('layouts.app', ['seo' => $seo])

@section('content')
    <div class="bg-obrava-azul text-white py-10 reticula-tecnica border-b-4 border-obrava-amarillo">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs text-white/70" aria-label="Migas de pan">
                <a href="{{ route('inicio') }}" class="hover:text-obrava-amarillo">Inicio</a>
                <span>/</span>
                <a href="{{ route('catalogos.index') }}" class="hover:text-obrava-amarillo">Catálogos</a>
                <span>/</span>
                <span class="font-bold text-obrava-amarillo">{{ $catalog['title'] }}</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-white sm:text-4xl">{{ $catalog['title'] }}</h1>
            <p class="mt-2 max-w-2xl text-sm text-white/80">{{ $catalog['subtitle'] }}</p>
        </div>
    </div>

    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-4 py-12 sm:px-6 lg:grid-cols-12 lg:px-8">
        <div class="lg:col-span-7">
            <form method="POST" action="{{ route('catalogos.download', $key) }}"
                  class="rounded-[8px] border border-obrava-linea bg-white p-6 sm:p-8 space-y-5">
                @csrf
                <div>
                    <h2 class="text-xl font-extrabold text-obrava-azul">Descarga el PDF</h2>
                    <p class="mt-1 text-sm text-obrava-acero">
                        Completa tus datos y descarga el catálogo al instante. Son {{ $count }} productos de referencia.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="rounded-[8px] border border-red-300 bg-red-50 p-4 text-sm text-red-800">
                        Revisa los campos marcados e inténtalo nuevamente.
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="lead_name" class="mb-1 block text-xs font-bold text-obrava-azul">Nombre y apellido *</label>
                        <input id="lead_name" type="text" name="name" value="{{ old('name') }}" required maxlength="160" autocomplete="name"
                               class="w-full rounded-[8px] border border-obrava-linea bg-obrava-superficie px-3.5 py-2.5 text-sm focus:border-obrava-azul focus:bg-white focus:outline-none">
                        @error('name')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="lead_email" class="mb-1 block text-xs font-bold text-obrava-azul">Correo de trabajo *</label>
                        <input id="lead_email" type="email" name="email" value="{{ old('email') }}" required maxlength="254" autocomplete="email"
                               class="w-full rounded-[8px] border border-obrava-linea bg-obrava-superficie px-3.5 py-2.5 text-sm focus:border-obrava-azul focus:bg-white focus:outline-none">
                        @error('email')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="lead_company" class="mb-1 block text-xs font-bold text-obrava-azul">Empresa *</label>
                        <input id="lead_company" type="text" name="company" value="{{ old('company') }}" required maxlength="160" autocomplete="organization"
                               class="w-full rounded-[8px] border border-obrava-linea bg-obrava-superficie px-3.5 py-2.5 text-sm focus:border-obrava-azul focus:bg-white focus:outline-none">
                        @error('company')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="lead_phone" class="mb-1 block text-xs font-bold text-obrava-azul">Teléfono (opcional)</label>
                        <input id="lead_phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel"
                               class="w-full rounded-[8px] border border-obrava-linea bg-obrava-superficie px-3.5 py-2.5 text-sm focus:border-obrava-azul focus:bg-white focus:outline-none">
                        @error('phone')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>
                </div>

                <label class="flex items-start gap-3 text-xs leading-relaxed text-obrava-acero">
                    <input type="checkbox" name="terms" value="1" required @checked(old('terms'))
                           class="mt-0.5 h-4 w-4 rounded border-obrava-linea text-obrava-azul focus:ring-obrava-azul">
                    <span>
                        Acepto que OBRAVA.CL use mis datos para enviarme el catálogo y contactarme por esta solicitud,
                        según la <a href="{{ route('legal.politicas') }}" class="font-bold text-obrava-azul underline">política de privacidad</a>.
                    </span>
                </label>
                @error('terms')<p class="text-xs font-semibold text-red-700">{{ $message }}</p>@enderror

                <button type="submit"
                        class="w-full cursor-pointer rounded-[8px] bg-obrava-amarillo px-6 py-3 text-sm font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600 focus:outline-none focus:ring-2 focus:ring-obrava-azul sm:w-auto">
                    Descargar catálogo PDF
                </button>
                <p class="text-[11px] text-obrava-acero">Descarga inmediata · Sin precios · Formato A4</p>
            </form>
        </div>

        <aside class="lg:col-span-5 space-y-4">
            <div class="rounded-[8px] border border-obrava-linea bg-white p-6">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-obrava-azul">Qué incluye</h2>
                <ul class="mt-3 space-y-2 text-sm text-obrava-acero">
                    @foreach ($rootLabels as $rootLabel)
                        <li class="flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-sm bg-obrava-amarillo" aria-hidden="true"></span>
                            {{ $rootLabel }}
                        </li>
                    @endforeach
                    <li class="flex items-center gap-2">
                        <span class="h-1.5 w-1.5 rounded-sm bg-obrava-amarillo" aria-hidden="true"></span>
                        Código, marca, unidad de venta, empaque y disponibilidad
                    </li>
                </ul>
            </div>

            <div class="rounded-[8px] border border-obrava-linea bg-obrava-superficie p-6 text-sm leading-relaxed text-obrava-acero">
                <p class="font-bold text-obrava-azul">¿Necesitas precios o stock real?</p>
                <p class="mt-1">
                    El catálogo es una referencia. La cotización formal valida disponibilidad, plazo y
                    alternativas equivalentes.
                </p>
                <a href="{{ route('rfq.public.create') }}" class="mt-3 inline-block font-bold text-obrava-azul underline">
                    Enviar requerimiento →
                </a>
            </div>
        </aside>
    </div>
@endsection
