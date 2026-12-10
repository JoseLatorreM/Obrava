<!DOCTYPE html>
<html lang="es-CL" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' — Portal Empresa OBRAVA.CL' : 'Portal Empresa — OBRAVA.CL' }}</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon_48.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon_192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicon_180.png') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Inter:wght@400;500;600;700;800&family=Roboto+Condensed:wght@700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full bg-[#F8FAFC] text-[#0B1F3B] antialiased selection:bg-[#F4C542] selection:text-[#0B1F3B]">
    <div x-data="{ mobileMenuOpen: false }" class="min-h-screen lg:flex">
        @include('layouts.partials.portal-sidebar', [
            'company' => $company,
            'membership' => $membership,
        ])

        <div class="flex min-w-0 flex-1 flex-col">
            @include('layouts.partials.portal-topbar', [
                'company' => $company,
                'membership' => $membership,
                'pageHeading' => $pageHeading ?? 'Portal Empresa',
                'pageSubheading' => $pageSubheading ?? 'Soluciones industriales · Tu aliado de abastecimiento.',
            ])

            <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @if (session('status'))
                    <div role="status" class="mb-5 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-5 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">
                        {{ session('error') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="mb-5 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900">
                        <p class="font-bold">Revisa los campos indicados:</p>
                        <ul class="mt-1 list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (! $company->isVerifiedActive())
                    <div class="mb-6 rounded-lg border border-[#F4C542] bg-[#0B1F3B] px-5 py-4 text-white">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-[#F4C542]">Estado de cuenta empresa: {{ $company->status->label() }}</p>
                                <p class="mt-1 text-sm text-slate-200">
                                    Ya puedes cargar requerimientos en el Cotizador. Los precios privados B2B se habilitan en cuanto nuestro equipo valide el RUT <span class="font-mono font-semibold text-white">{{ $company->rut_display }}</span>.
                                </p>
                            </div>
                            <a href="{{ route('portal.cotizador') }}"
                               class="inline-flex items-center rounded-lg bg-[#F4C542] px-4 py-2 text-xs font-bold text-[#0B1F3B] hover:bg-[#E9B834] focus:outline-none focus:ring-2 focus:ring-[#F4C542]">
                                Solicitar cotización ahora →
                            </a>
                        </div>
                    </div>
                @endif

                {{ $slot }}
            </main>

            <footer class="border-t border-[#CBD5E1] bg-white px-4 py-4 text-xs text-[#64748B] sm:px-6 lg:px-8">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2">
                    <span><strong>OBRAVA.CL</strong> · Soluciones industriales · Tu aliado de abastecimiento.</span>
                    <span>Sesión privada empresarial · Región de lanzamiento: RM</span>
                </div>
            </footer>
        </div>
    </div>
    @livewireScripts
</body>
</html>
