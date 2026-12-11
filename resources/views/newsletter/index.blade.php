@extends('layouts.app', ['seo' => $seo])

@section('content')
    <div class="bg-obrava-azul text-white py-12 reticula-tecnica border-b-4 border-obrava-amarillo">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs text-white/70 mb-2 flex items-center gap-2" aria-label="Migas de pan">
                <a href="{{ route('inicio') }}" class="hover:text-obrava-amarillo">Inicio</a>
                <span>/</span>
                <span class="text-obrava-amarillo font-bold">Newsletter</span>
            </nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-white">Una selección mensual para abastecer mejor</h1>
            <p class="text-sm text-white/80 mt-2 max-w-2xl">
                Un correo al mes con novedades, criterios de compra y productos relevantes para obras y
                empresas. Sin ruido y sin compartir tu correo con terceros.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 gap-10 lg:grid-cols-12">
        <div class="lg:col-span-7 space-y-6">
            <div class="rounded-lg border border-obrava-linea bg-obrava-azul p-6 sm:p-8">
                <h2 class="text-lg font-extrabold text-white">Elige tu área y confirma tu correo</h2>
                <p class="mt-1 mb-5 text-xs leading-relaxed text-white/70">
                    Te enviaremos un enlace de confirmación. La suscripción se activa recién cuando haces clic.
                </p>
                @include('newsletter.partials.form', ['segments' => $segments, 'formPrefix' => 'page'])
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-lg border border-obrava-linea bg-white p-4">
                    <p class="text-sm font-extrabold text-obrava-azul">1 correo al mes</p>
                    <p class="mt-1 text-xs leading-relaxed text-obrava-acero">Una edición por segmento, sin envíos extra ni recordatorios.</p>
                </div>
                <div class="rounded-lg border border-obrava-linea bg-white p-4">
                    <p class="text-sm font-extrabold text-obrava-azul">Doble confirmación</p>
                    <p class="mt-1 text-xs leading-relaxed text-obrava-acero">Solo activamos el correo cuando la persona lo confirma.</p>
                </div>
                <div class="rounded-lg border border-obrava-linea bg-white p-4">
                    <p class="text-sm font-extrabold text-obrava-azul">Baja en un clic</p>
                    <p class="mt-1 text-xs leading-relaxed text-obrava-acero">Cada envío incluye un enlace de baja inmediata.</p>
                </div>
            </div>
        </div>

        <aside class="lg:col-span-5 space-y-4">
            <div class="rounded-lg border border-obrava-linea bg-white p-6">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-obrava-azul">Segmentos disponibles</h2>
                <ul class="mt-3 space-y-3">
                    @foreach ($segments as $slug => $segment)
                        <li class="border-l-2 border-obrava-amarillo pl-3">
                            <p class="text-sm font-bold text-obrava-azul">{{ $segment['label'] }}</p>
                            <p class="text-xs leading-relaxed text-obrava-acero">{{ $segment['description'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="rounded-lg border border-obrava-linea bg-obrava-superficie p-6 text-xs leading-relaxed text-obrava-acero">
                <p class="font-bold text-obrava-azul">¿Necesitas cotizar ahora?</p>
                <p class="mt-1">
                    La newsletter no reemplaza una cotización formal.
                    <a href="{{ route('rfq.public.create') }}" class="font-bold text-obrava-azul underline">Envía tu requerimiento</a>
                    y el equipo comercial lo revisa.
                </p>
            </div>
        </aside>
    </div>
@endsection
