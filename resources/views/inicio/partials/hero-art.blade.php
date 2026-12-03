{{-- Ilustración técnica propia (no es una fotografía de producto). --}}
<svg viewBox="0 0 560 480"
     class="h-auto w-full rounded-xl"
     role="img"
     aria-labelledby="hero-art-title">
    <title id="hero-art-title">Ilustración técnica de equipo de seguridad, herramientas y fijaciones industriales</title>

    <defs>
        <linearGradient id="hero-panel" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#17395E"/>
            <stop offset="1" stop-color="#0B1F3B"/>
        </linearGradient>
        <linearGradient id="hero-steel" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#E2EAF2"/>
            <stop offset="1" stop-color="#9FB2C4"/>
        </linearGradient>
        <pattern id="hero-grid" width="32" height="32" patternUnits="userSpaceOnUse">
            <path d="M32 0H0V32" fill="none" stroke="#9FB4C9" stroke-opacity="0.12" stroke-width="1"/>
        </pattern>
    </defs>

    <rect width="560" height="480" rx="18" fill="url(#hero-panel)"/>
    <rect width="560" height="480" rx="18" fill="url(#hero-grid)"/>

    {{-- Marco hexagonal de marca --}}
    <path d="M280 34 458 137v206L280 446 102 343V137Z" fill="none" stroke="#8DA7C0" stroke-opacity="0.35" stroke-width="1.2"/>
    <path d="M280 60 435 150v180L280 420 125 330V150Z" fill="none" stroke="#8DA7C0" stroke-opacity="0.18" stroke-width="1" stroke-dasharray="4 8"/>

    {{-- Marcas técnicas y rótulos --}}
    <g stroke="#8DA7C0" stroke-opacity="0.45" stroke-width="1">
        <path d="M36 92h70M36 88v8M106 88v8"/>
        <path d="M454 390h70M454 386v8M524 386v8"/>
        <path d="M36 92v18M524 390v18"/>
    </g>
    <g font-family="IBM Plex Mono, ui-monospace, monospace" font-size="9" letter-spacing="1.6" fill="#8DA7C0">
        <text x="36" y="80">SUMINISTRO INDUSTRIAL</text>
        <text x="36" y="132" fill="#F4C542">01 / CATÁLOGO B2B</text>
        <text x="454" y="378" text-anchor="end">OBRAVA / INDUSTRIAL</text>
    </g>

    <circle cx="205" cy="275" r="120" fill="none" stroke="#8DA7C0" stroke-opacity="0.22" stroke-width="1" stroke-dasharray="3 8"/>
    <path d="M0 430 560 372v108H0z" fill="#F4C542" opacity="0.1"/>

    {{-- Llave combinada, detrás del casco --}}
    <g transform="translate(142 352) rotate(-38)">
        <rect x="-9" y="-92" width="18" height="158" rx="9" fill="url(#hero-steel)"/>
        <path d="M-27 -122h54v28a27 27 0 0 1-54 0z" fill="url(#hero-steel)"/>
        <rect x="-10" y="-122" width="20" height="24" fill="#0B1F3B" opacity="0.72"/>
        <rect x="-4" y="-78" width="8" height="126" rx="4" fill="#FFFFFF" opacity="0.22"/>
    </g>

    {{-- Casco de seguridad --}}
    <g transform="translate(205 272)">
        <path d="M-72 28a72 72 0 0 1 144 0z" fill="#F4C542"/>
        <path d="M-72 28a72 72 0 0 1 144 0" fill="none" stroke="#0B1F3B" stroke-opacity="0.22" stroke-width="2"/>
        <path d="M-10 -36h20v64h-20z" fill="#E9B834" opacity="0.75"/>
        <path d="M-92 28h184a10 10 0 0 1 10 10v13H-102V38a10 10 0 0 1 10-10z" fill="#E9B834"/>
        <path d="M-92 28h184a10 10 0 0 1 10 10v4H-102v-4a10 10 0 0 1 10-10z" fill="#FFE08A" opacity="0.6"/>
    </g>

    {{-- Engranaje --}}
    <g transform="translate(406 158)">
        <g fill="#C3D0DD">
            <rect x="-8" y="-62" width="16" height="26" rx="3"/>
            <g transform="rotate(45)"><rect x="-8" y="-62" width="16" height="26" rx="3"/></g>
            <g transform="rotate(90)"><rect x="-8" y="-62" width="16" height="26" rx="3"/></g>
            <g transform="rotate(135)"><rect x="-8" y="-62" width="16" height="26" rx="3"/></g>
            <g transform="rotate(180)"><rect x="-8" y="-62" width="16" height="26" rx="3"/></g>
            <g transform="rotate(225)"><rect x="-8" y="-62" width="16" height="26" rx="3"/></g>
            <g transform="rotate(270)"><rect x="-8" y="-62" width="16" height="26" rx="3"/></g>
            <g transform="rotate(315)"><rect x="-8" y="-62" width="16" height="26" rx="3"/></g>
        </g>
        <circle r="45" fill="url(#hero-steel)"/>
        <circle r="16" fill="#0B1F3B" stroke="#8DA7C0" stroke-opacity="0.65" stroke-width="2"/>
    </g>

    {{-- Perno con tuerca --}}
    <g transform="translate(376 326) rotate(18)">
        <rect x="-10" y="30" width="20" height="82" rx="4" fill="#B7C6D4"/>
        <g stroke="#0B1F3B" stroke-opacity="0.22" stroke-width="2">
            <path d="M-10 44h20M-10 54h20M-10 64h20M-10 74h20M-10 84h20M-10 94h20M-10 104h20"/>
        </g>
        <path d="M0 -40 34 -20 34 20 0 40 -34 20 -34 -20Z" fill="url(#hero-steel)" stroke="#7C93AC" stroke-width="1.5"/>
        <circle r="13" fill="#0B1F3B" opacity="0.4"/>
    </g>

    {{-- Cruces de registro --}}
    <g stroke="#F4C542" stroke-opacity="0.7" stroke-width="1">
        <path d="M470 250h16M478 242v16"/>
        <path d="M74 322h16M82 314v16"/>
    </g>

    <rect x="1" y="1" width="558" height="478" rx="17" fill="none" stroke="#FFFFFF" stroke-opacity="0.12"/>
</svg>
