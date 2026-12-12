<!DOCTYPE html>
<html lang="es-CL">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('layouts.partials.seo', ['seo' => $seo ?? []])

    {{-- Orden pensado para Google: ICO/PNG primero, SVG al final (Search no soporta SVG). --}}
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon_32.png') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon_48.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon_192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicon_180.png') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <link
        rel="preconnect"
        href="https://fonts.bunny.net"
    >
    <link
        href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800|ibm-plex-mono:400,500,600&display=swap"
        rel="stylesheet"
    />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col bg-obrava-superficie text-obrava-azul @yield('body_class')">
    <a href="#contenido-principal"
       class="sr-only rounded-md bg-obrava-amarillo px-4 py-3 text-sm font-extrabold text-obrava-azul focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100]">
        Saltar al contenido principal
    </a>

    @include('layouts.partials.navbar')

    @if (session('status'))
        <div class="bg-obrava-amarillo-50 border-b border-obrava-amarillo" role="status">
            <div class="mx-auto max-w-7xl px-4 py-3 sm:px-6 lg:px-8 text-sm font-semibold text-obrava-azul">
                {{ session('status') }}
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="bg-red-50 border-b border-red-200" role="alert">
            <div class="mx-auto max-w-7xl px-4 py-3 sm:px-6 lg:px-8 text-sm font-semibold text-red-800">
                {{ session('error') }}
            </div>
        </div>
    @endif

    <main id="contenido-principal" tabindex="-1" class="flex-1">
        @yield('content')
    </main>

    @include('comparador.partials.bar')

    @include('layouts.partials.footer')

    @livewireScripts
</body>
</html>
