@php
    $compareIds = app(\App\Services\Catalog\ProductComparator::class)->ids();
    $compareCount = count($compareIds);
@endphp

@if ($compareCount > 0 && ! request()->routeIs('comparador.index'))
    <div class="fixed inset-x-0 bottom-4 z-40 px-4">
        <div class="mx-auto flex max-w-2xl flex-wrap items-center justify-between gap-3 rounded-[8px] border border-obrava-azul bg-obrava-azul px-4 py-3 text-white shadow-lg">
            <p class="text-sm font-semibold">
                {{ $compareCount }} {{ $compareCount === 1 ? 'producto' : 'productos' }} en el comparador
            </p>
            <div class="flex items-center gap-3">
                <form method="POST" action="{{ route('comparador.clear') }}">
                    @csrf
                    <button type="submit" class="cursor-pointer text-xs font-semibold text-white/80 underline hover:text-white">
                        Vaciar
                    </button>
                </form>
                <a href="{{ route('comparador.index') }}"
                   class="rounded-[8px] bg-obrava-amarillo px-3.5 py-2 text-xs font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600">
                    Comparar →
                </a>
            </div>
        </div>
    </div>
@endif
