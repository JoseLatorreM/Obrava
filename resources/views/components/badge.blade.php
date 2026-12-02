@props([
    'variant' => 'neutral',
])

@php
    $variants = [
        'neutral' => 'bg-obrava-niebla text-obrava-grafito border border-obrava-linea',
        'azul' => 'bg-obrava-azul text-white',
        'amarillo' => 'bg-obrava-amarillo-50 text-obrava-azul border border-obrava-amarillo',
        'success' => 'bg-emerald-50 text-emerald-800 border border-emerald-200',
        'danger' => 'bg-red-50 text-red-800 border border-red-200',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2.5 py-0.5 rounded text-xs font-semibold ' . ($variants[$variant] ?? $variants['neutral'])]) }}>
    {{ $slot }}
</span>
