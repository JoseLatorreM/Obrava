@props([
    'variant' => 'standard',
    'eyebrow' => null,
    'title' => null,
    'description' => null,
    'breadcrumbs' => [],
])

@php
    $isCompact = $variant === 'compact';
    $isFeature = $variant === 'feature';
    $padding = $isCompact ? 'py-8 sm:py-10' : 'py-10 sm:py-14';
    $titleSize = match ($variant) {
        'compact' => 'text-2xl sm:text-3xl',
        'feature' => 'text-3xl sm:text-4xl lg:text-5xl',
        default => 'text-3xl sm:text-4xl',
    };
@endphp

<section {{ $attributes->class(['ob-page-hero relative overflow-hidden border-b-4 border-obrava-amarillo bg-obrava-azul text-white']) }}>
    <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 {{ $padding }}">
        @if (! empty($breadcrumbs))
            <nav aria-label="Ruta de navegación" class="mb-5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-white/70">
                @foreach ($breadcrumbs as $crumb)
                    @if (! $loop->last && ! empty($crumb['url']))
                        <a href="{{ $crumb['url'] }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">{{ $crumb['label'] }}</a>
                        <span aria-hidden="true">/</span>
                    @else
                        <span class="font-bold text-obrava-amarillo" @if ($loop->last) aria-current="page" @endif>{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif

        <div @class(['grid gap-8 lg:grid-cols-12 lg:items-end' => $isFeature])>
            <div @class(['lg:col-span-7' => $isFeature, 'max-w-3xl' => ! $isFeature])>
                @if ($eyebrow)
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-obrava-amarillo">{{ $eyebrow }}</p>
                @endif

                @if ($title)
                    <h1 class="mt-2 font-extrabold tracking-tight text-white {{ $titleSize }}">{{ $title }}</h1>
                @endif

                @if ($description)
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-white/80 sm:text-base">{{ $description }}</p>
                @endif

                @isset($meta)
                    <div class="mt-3 text-xs text-white/60">{{ $meta }}</div>
                @endisset

                @isset($actions)
                    <div class="mt-6 flex flex-wrap gap-3">{{ $actions }}</div>
                @endisset
            </div>

            @if ($isFeature && isset($aside))
                <div class="lg:col-span-5">{{ $aside }}</div>
            @endif
        </div>
    </div>
</section>
