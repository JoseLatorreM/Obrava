<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if (config('obrava.preview.noindex', true))
        <meta name="robots" content="noindex, nofollow, noarchive">
    @endif

    <title>{{ isset($title) ? $title . ' — OBRAVA.CL' : 'OBRAVA.CL — Soluciones industriales · Tu aliado de abastecimiento.' }}</title>
    <meta name="description" content="{{ $metaDescription ?? 'OBRAVA.CL — Soluciones industriales. Tu aliado de abastecimiento empresarial B2B para herramientas, seguridad y EPP, pernos, consumibles, materiales y maquinaria.' }}">

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon_32.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicon_180.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800|roboto-condensed:700|ibm-plex-mono:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col bg-obrava-superficie text-obrava-azul">
    @include('layouts.partials.navbar')

    @if (session('status'))
        <div class="bg-obrava-amarillo-50 border-b border-obrava-amarillo">
            <div class="mx-auto max-w-7xl px-4 py-3 sm:px-6 lg:px-8 text-sm font-semibold text-obrava-azul">
                {{ session('status') }}
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="bg-red-50 border-b border-red-200">
            <div class="mx-auto max-w-7xl px-4 py-3 sm:px-6 lg:px-8 text-sm font-semibold text-red-800">
                {{ session('error') }}
            </div>
        </div>
    @endif

    <main class="flex-1">
        @yield('content')
    </main>

    @include('layouts.partials.footer')

    @livewireScripts
</body>
</html>
