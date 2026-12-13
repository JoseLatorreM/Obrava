<div x-data="{ open: false }"
     x-cloak
     x-effect="document.body.classList.toggle('overflow-hidden', open); document.body.classList.toggle('quote-drawer-open', open);
         const main = document.querySelector('main');
         const footer = document.querySelector('body > footer');
         if (main) main.toggleAttribute('inert', open);
         if (footer) footer.toggleAttribute('inert', open);
         if (open) { $nextTick(() => { if (! $refs.panel?.contains(document.activeElement)) document.getElementById('public-quote-close')?.focus(); }); }"
     @quote-open.window="open = true; setTimeout(() => { if (! $refs.panel?.contains(document.activeElement)) document.getElementById('public-quote-close')?.focus(); }, 120)"
     @keydown.escape.window="if (open) { open = false; $nextTick(() => $refs.trigger?.focus()); }">
    <button type="button"
            x-ref="trigger"
            @click="open = true; $nextTick(() => document.getElementById('public-quote-close')?.focus())"
            :aria-expanded="open ? 'true' : 'false'"
            aria-controls="public-quote-drawer"
            aria-label="Abrir cotización, {{ $units }} {{ $units === 1 ? 'unidad' : 'unidades' }}"
            class="relative inline-flex min-h-10 items-center gap-2 rounded-md border border-white/20 bg-white/5 px-2.5 py-2 text-sm font-bold text-white transition-colors hover:bg-white/10">
        <svg class="h-5 w-5 text-obrava-amarillo" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h7.5M8.25 10.5h7.5m-7.5 3.75h4.5M5.25 3.75h13.5A1.5 1.5 0 0 1 20.25 5.25v10.5a1.5 1.5 0 0 1-1.5 1.5h-7.5l-4.5 3v-3h-1.5a1.5 1.5 0 0 1-1.5-1.5V5.25a1.5 1.5 0 0 1 1.5-1.5Z"/>
        </svg>
        <span class="hidden lg:inline">Cotización</span>
        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-obrava-amarillo px-1.5 text-xs font-extrabold text-obrava-azul">
            {{ $units }}
        </span>
    </button>

    <div x-show="open"
         x-cloak
         id="public-quote-drawer-backdrop"
         class="fixed inset-0 z-[60] bg-obrava-azul/60"
         x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="open = false; $nextTick(() => $refs.trigger?.focus())"
         aria-hidden="true"></div>

    <aside x-show="open"
           x-cloak
           x-ref="panel"
           id="public-quote-drawer"
           role="dialog"
           aria-modal="true"
           aria-labelledby="public-quote-title"
           tabindex="-1"
           class="fixed inset-y-0 right-0 z-[70] flex w-[min(27rem,100vw)] flex-col bg-white shadow-2xl"
           x-transition:enter="transition ease-out duration-300 motion-reduce:transition-none"
           x-transition:enter-start="translate-x-full opacity-0"
           x-transition:enter-end="translate-x-0 opacity-100"
           x-transition:leave="transition ease-in duration-200 motion-reduce:transition-none"
           x-transition:leave-start="translate-x-0 opacity-100"
           x-transition:leave-end="translate-x-full opacity-0">
        <header class="flex items-center justify-between gap-3 border-b border-obrava-linea px-5 py-4">
            <div>
                <h2 id="public-quote-title" class="text-lg font-extrabold text-obrava-azul">Tu cotización</h2>
                <p class="mt-0.5 text-xs text-obrava-acero">
                    {{ $count }} {{ $count === 1 ? 'producto' : 'productos' }} · {{ $units }} {{ $units === 1 ? 'unidad' : 'unidades' }}
                </p>
            </div>
            <button type="button"
                    x-ref="close"
                    id="public-quote-close"
                    @click="open = false; $nextTick(() => $refs.trigger?.focus())"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-md text-obrava-acero transition-colors hover:bg-obrava-superficie hover:text-obrava-azul"
                    aria-label="Cerrar cotización">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="m6 6 12 12M18 6 6 18"/>
                </svg>
            </button>
        </header>

        <div class="flex-1 overflow-y-auto px-5 py-4">
            @if ($lines->isEmpty())
                <div class="rounded-lg border border-dashed border-obrava-linea bg-obrava-superficie p-6 text-center">
                    <p class="text-sm font-bold text-obrava-azul">Tu lista está vacía.</p>
                    <p class="mt-1 text-xs leading-relaxed text-obrava-acero">
                        Agrega productos desde el catálogo para preparar tu requerimiento.
                    </p>
                </div>
            @else
                <ul class="divide-y divide-obrava-linea">
                    @foreach ($lines as $line)
                        @php($product = $line['product'])
                        <li class="flex gap-3 py-4">
                            <a href="{{ route('producto.show', $product->slug) }}"
                               class="flex h-16 w-16 shrink-0 items-center justify-center rounded border border-obrava-linea bg-obrava-superficie p-1.5"
                               aria-label="Ver ficha de {{ $product->name }}">
                                @if ($product->primaryImageUrl())
                                    <img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->name }}" class="h-full w-full object-contain">
                                @else
                                    <x-category-icon :slug="$product->category?->slug" class="h-7 w-7 text-obrava-acero" />
                                @endif
                            </a>

                            <div class="min-w-0 flex-1">
                                <a href="{{ route('producto.show', $product->slug) }}" class="line-clamp-2 text-sm font-bold text-obrava-azul hover:underline">
                                    {{ $product->name }}
                                </a>
                                <p class="mt-0.5 truncate font-mono text-[11px] text-obrava-acero">
                                    {{ $product->obrava_sku ?: $product->sku ?: 'S/C' }} · {{ $product->unit ?: 'unidad' }}
                                </p>

                                <div class="mt-2 flex items-center justify-between gap-2">
                                    <div class="inline-flex items-center rounded border border-obrava-linea">
                                        <button type="button"
                                                wire:click="decrement({{ $product->id }})"
                                                class="inline-flex h-9 w-9 items-center justify-center text-sm font-bold text-obrava-azul hover:bg-obrava-superficie"
                                                aria-label="Reducir cantidad de {{ $product->name }}">−</button>
                                        <span class="min-w-8 px-2 text-center text-sm font-bold text-obrava-azul">{{ $line['quantity'] }}</span>
                                        <button type="button"
                                                wire:click="increment({{ $product->id }})"
                                                class="inline-flex h-9 w-9 items-center justify-center text-sm font-bold text-obrava-azul hover:bg-obrava-superficie"
                                                aria-label="Aumentar cantidad de {{ $product->name }}">+</button>
                                    </div>

                                    <button type="button"
                                            wire:click="remove({{ $product->id }})"
                                            class="text-xs font-semibold text-red-700 underline underline-offset-2 hover:text-red-800"
                                            aria-label="Quitar {{ $product->name }} de la cotización">
                                        Quitar
                                    </button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <footer class="space-y-3 border-t border-obrava-linea bg-obrava-superficie px-5 py-4">
            <p class="text-[11px] leading-relaxed text-obrava-acero">
                Sin precios. El equipo comercial valida stock, plazos y condiciones antes de cotizar.
            </p>

            @if ($lines->isNotEmpty())
                <a href="{{ route('rfq.public.create') }}"
                   class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md bg-obrava-azul px-4 py-3 text-sm font-extrabold text-white transition-colors hover:bg-obrava-azul-800">
                    Solicitar cotización
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M5 12h14m-5-5 5 5-5 5"/>
                    </svg>
                </a>

                <a href="{{ route('bravo.send', ['q' => $quoteText]) }}"
                   class="inline-flex min-h-10 w-full items-center justify-center rounded-md border border-obrava-azul px-4 py-2.5 text-xs font-bold text-obrava-azul hover:bg-white">
                    Recibir PDF por correo o WhatsApp
                </a>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2">
                <button type="button"
                        @click="open = false; $nextTick(() => $refs.trigger?.focus())"
                        class="text-xs font-bold text-obrava-azul underline underline-offset-4 hover:text-obrava-azul-800">
                    Seguir explorando
                </button>

                @if ($lines->isNotEmpty())
                    <button type="button"
                            wire:click="clear"
                            class="text-xs font-semibold text-obrava-acero underline underline-offset-4 hover:text-red-700">
                        Vaciar lista
                    </button>
                @endif
            </div>
        </footer>
    </aside>
</div>
