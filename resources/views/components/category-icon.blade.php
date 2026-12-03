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

        @default
            <path d="m12 2 8 4.5v11L12 22l-8-4.5v-11z"/>
            <path d="m4 6.5 8 4.5 8-4.5M12 11v11"/>
    @endswitch
</svg>
