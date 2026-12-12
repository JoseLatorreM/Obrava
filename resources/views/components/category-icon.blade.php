@props(['slug' => null, 'class' => 'h-6 w-6'])

@php
    $name = $slug ?? 'default';
@endphp

<svg {{ $attributes->merge(['class' => $class, 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.6', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true']) }}>
    @switch($name)
        @case('herramientas')
            <path d="M14.7 6.3a4.5 4.5 0 0 0 6 6l-2.1-2.1 1.4-1.4-3.8-3.8-1.4 1.4z"/>
            <path d="M13.4 7.6 4.5 16.5a2.1 2.1 0 0 0 3 3l8.9-8.9"/>
            @break

        @case('seguridad-y-epp')
            <path d="M5 15v-2.2a7 7 0 0 1 14 0V15"/>
            <path d="M3.5 15.5h17a1 1 0 0 1 1 1V19H2.5v-2.5a1 1 0 0 1 1-1Z"/>
            <path d="M10 7.4V5.5h4v1.9"/>
            @break

        @case('pernos-y-fijaciones')
            <path d="m12 2 7 4v8l-7 4-7-4V6z"/>
            <circle cx="12" cy="10" r="3.2"/>
            <path d="M12 2v4.8M12 13.2V18M8.4 8l-3.3-2M15.6 8l3.3-2M8.4 12l-3.3 2M15.6 12l3.3 2"/>
            @break

        @case('consumibles')
            <circle cx="12" cy="12" r="9"/>
            <circle cx="12" cy="12" r="2.2"/>
            <path d="M12 3v3.3M21 12h-3.3M12 21v-3.3M3 12h3.3"/>
            @break

        @case('materiales')
            <path d="m3 8 6-3 6 3-6 3z"/>
            <path d="m3 13 6-3 6 3-6 3z"/>
            <path d="m9 16 6-3 6 3-6 3z"/>
            @break

        @case('maquinaria')
            <circle cx="12" cy="12" r="3.2"/>
            <path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.7 1.7-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6v.2h-2.4v-.2a1.7 1.7 0 0 0-1.1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1L7.9 17l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.6-1H6.5v-2.4h.2a1.7 1.7 0 0 0 1.6-1.1 1.7 1.7 0 0 0-.3-1.9L7.9 8.5 9.6 6.8l.1.1a1.7 1.7 0 0 0 1.9.3 1.7 1.7 0 0 0 1-1.6v-.2h2.4v.2a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1 1.7 1.7-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1h.2V14h-.2a1.7 1.7 0 0 0-1.5 1Z"/>
            @break

        @case('soldadura-y-abrasivos')
            <path d="M12 3c2.2 3.2 4.5 5.5 4.5 8.5a4.5 4.5 0 0 1-9 0C7.5 9.5 8.8 8.2 10 6.5"/>
            <path d="M10.5 12.5c.9 1.1 1.5 2 1.5 3a2 2 0 1 1-4 0c0-1 .8-1.9 1.5-2.8"/>
            <path d="M19 4l1.5 1.5M4 4l1.5 1.5M19 19l1.5 1.5M4 19l1.5 1.5"/>
            @break

        @case('seguridad-industrial')
        @case('seguridad-y-epp')
            <path d="M5 15v-2.2a7 7 0 0 1 14 0V15"/>
            <path d="M3.5 15.5h17a1 1 0 0 1 1 1V19H2.5v-2.5a1 1 0 0 1 1-1Z"/>
            <path d="M10 7.4V5.5h4v1.9"/>
            @break

        @case('instrumentacion-y-medicion')
            <path d="M4 18a8 8 0 1 1 16 0"/>
            <path d="M12 14l4-4"/>
            <path d="M12 18v.5M6.3 14.3l.4.4M17.7 14.3l-.4.4"/>
            <path d="M4 18h16"/>
            @break

        @case('maquinaria-y-repuestos')
        @case('maquinaria')
            <circle cx="12" cy="12" r="3.2"/>
            <path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.7 1.7-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6v.2h-2.4v-.2a1.7 1.7 0 0 0-1.1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1L7.9 17l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.6-1H6.5v-2.4h.2a1.7 1.7 0 0 0 1.6-1.1 1.7 1.7 0 0 0-.3-1.9L7.9 8.5 9.6 6.8l.1.1a1.7 1.7 0 0 0 1.9.3 1.7 1.7 0 0 0 1-1.6v-.2h2.4v.2a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1 1.7 1.7-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1h.2V14h-.2a1.7 1.7 0 0 0-1.5 1Z"/>
            @break

        @case('mantenimiento-industrial')
            <path d="M14.5 5.5a4 4 0 0 0 5 5l-1.8-1.8 1.2-1.2-3.2-3.2-1.2 1.2Z"/>
            <path d="M13.4 6.6 5 15a2 2 0 1 0 2.8 2.8l8.4-8.4"/>
            <path d="m9 9 6 6"/>
            @break

        @case('hidraulica-y-neumatica')
            <path d="M12 3.5c3.2 3.8 5.5 6.4 5.5 9.2a5.5 5.5 0 0 1-11 0c0-2.8 2.3-5.4 5.5-9.2Z"/>
            <path d="M9.5 14a2.5 2.5 0 0 0 2.5 2.5"/>
            <path d="M3 20h18"/>
            @break

        @case('materiales-de-construccion')
        @case('materiales')
            <path d="m3 8 6-3 6 3-6 3z"/>
            <path d="m3 13 6-3 6 3-6 3z"/>
            <path d="m9 16 6-3 6 3-6 3z"/>
            @break

        @case('electricidad-e-iluminacion')
            <path d="m13 2-8 11h6l-1 9 8-11h-6z"/>
            @break

        @case('automotriz-y-transporte')
            <path d="M3 16V8h10l3 4h5v4"/>
            <path d="M3 16h1.5M9.5 16h5M18.5 16H21"/>
            <circle cx="6.5" cy="17.5" r="1.8"/>
            <circle cx="16.5" cy="17.5" r="1.8"/>
            <path d="M3 11h10"/>
            @break

        @case('aseo-higiene-y-servicios-generales')
            <path d="M9 8h6l1 13H8z"/>
            <path d="M10 8V5h4v3"/>
            <path d="M15 5h3v3M18 8l2-1"/>
            <path d="M11 12h2"/>
            @break

        @case('oficina-y-tecnologia')
            <rect x="3" y="5" width="18" height="11" rx="1.5"/>
            <path d="M9 20h6M12 16v4"/>
            @break

        @case('infraestructura-y-energia')
            <path d="M4 21V8l8-5 8 5v13"/>
            <path d="M9 21v-6h6v6"/>
            <path d="M9 11h.01M15 11h.01"/>
            @break

        @case('servicios-industriales')
            <circle cx="8" cy="8" r="2.5"/>
            <circle cx="16" cy="8" r="2.5"/>
            <path d="M3 20v-1a5 5 0 0 1 10 0v1M11 20v-1a5 5 0 0 1 10 0v1"/>
            @break

        @default
            <path d="m12 2 8 4.5v11L12 22l-8-4.5v-11z"/>
            <path d="m4 6.5 8 4.5 8-4.5M12 11v11"/>
    @endswitch
</svg>
