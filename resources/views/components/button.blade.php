@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 font-bold rounded-md transition focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed';

    $variants = [
        'primary' => 'bg-obrava-amarillo text-obrava-azul hover:bg-obrava-amarillo-600 focus:ring-obrava-amarillo',
        'secondary' => 'bg-obrava-azul text-white hover:bg-obrava-azul-800 focus:ring-obrava-azul',
        'outline' => 'border-2 border-obrava-azul text-obrava-azul hover:bg-obrava-azul hover:text-white focus:ring-obrava-azul',
        'ghost' => 'text-obrava-azul hover:bg-obrava-niebla focus:ring-obrava-azul',
    ];

    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2.5 text-sm',
        'lg' => 'px-6 py-3.5 text-base',
    ];

    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
