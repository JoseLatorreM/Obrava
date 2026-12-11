@extends('layouts.app', ['seo' => $seo])

@section('content')
    <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 py-16">
        <div class="rounded-lg border border-obrava-linea bg-white p-8 text-center">
            <p class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">
                {{ $justConfirmed ? 'Suscripción confirmada' : 'Suscripción ya activa' }}
            </p>
            <h1 class="mt-2 text-2xl sm:text-3xl font-extrabold text-obrava-azul">
                {{ $justConfirmed ? 'Listo, quedaste suscrito' : 'Tu correo ya estaba confirmado' }}
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-obrava-acero">
                <strong class="text-obrava-azul">{{ $email }}</strong> recibirá la newsletter de
                <strong class="text-obrava-azul">{{ $segment }}</strong>, un correo al mes.
                Puedes darte de baja desde cualquier envío.
            </p>

            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('catalogo') }}"
                   class="rounded-lg bg-obrava-azul px-5 py-2.5 text-sm font-extrabold text-white hover:bg-[#14305a]">
                    Explorar catálogo
                </a>
                <a href="{{ route('guias.index') }}"
                   class="rounded-lg border border-obrava-linea px-5 py-2.5 text-sm font-extrabold text-obrava-azul hover:bg-obrava-superficie">
                    Leer guías técnicas
                </a>
            </div>
        </div>
    </div>
@endsection
