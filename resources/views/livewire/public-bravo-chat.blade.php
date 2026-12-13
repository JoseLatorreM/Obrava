<div x-data="{ open: {{ $mode === 'page' ? 'true' : 'false' }} }"
     @if ($mode !== 'page')
     x-on:open-bravo-chat.window="open = true; $nextTick(() => $refs.messageInput?.focus())"
     x-on:quote-open.window="open = false"
     @keydown.escape.window="if (open) { open = false; $nextTick(() => $refs.launcher?.focus()); }"
     x-effect="document.body.classList.toggle('overflow-hidden', open && window.matchMedia('(max-width: 767px)').matches)"
     @endif
     class="{{ $mode === 'page' ? 'relative w-full' : 'fixed bottom-4 right-4 z-50 flex flex-col items-end gap-3 print:hidden' }}">
    @if ($mode !== 'page')
    <div x-show="open"
         x-cloak
         class="fixed inset-0 z-40 bg-obrava-azul/60 md:hidden"
         @click="open = false; $nextTick(() => $refs.launcher?.focus())"
         aria-hidden="true"></div>
    @endif

    <section x-show="open"
             x-cloak
             x-ref="panel"
             id="public-bravo-chat-panel"
             role="dialog"
             @if ($mode !== 'page')
             :aria-modal="open && window.innerWidth < 768 ? 'true' : null"
             @endif
             aria-labelledby="public-bravo-title"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-3"
             class="{{ $mode === 'page' ? 'relative z-10 flex h-[min(780px,calc(100svh-300px))] min-h-[520px] w-full flex-col overflow-hidden rounded-lg border border-obrava-linea bg-white shadow-sm' : 'relative z-50 flex h-[min(620px,calc(100dvh-2rem))] w-[calc(100vw-2rem)] max-w-md flex-col overflow-hidden rounded-lg border border-obrava-linea bg-white shadow-2xl max-md:fixed max-md:inset-0 max-md:h-[100dvh] max-md:w-full max-md:max-w-none max-md:rounded-none max-md:border-0' }}">
        <header class="flex shrink-0 items-center justify-between gap-3 border-b-2 border-obrava-amarillo bg-obrava-azul px-4 py-3 text-white">
            <div class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}"
                     alt=""
                     class="h-9 w-9 shrink-0 rounded-full border-2 border-obrava-amarillo object-cover">
                <div class="min-w-0">
                    <h2 id="public-bravo-title" class="truncate text-sm font-extrabold text-white">
                        BRAVO <span class="hidden sm:inline">· Asistente de compras</span>
                    </h2>
                    <p class="mt-0.5 text-[11px] font-semibold {{ $aiActive ? 'text-obrava-amarillo' : 'text-slate-300' }}">
                        {{ $aiActive ? 'En línea · responde por chat' : 'Modo guiado · información oficial' }}
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-1">
                @if (count($messages) > 0)
                    <button type="button"
                            wire:click="clear"
                            wire:confirm="¿Limpiar esta conversación?"
                            wire:loading.attr="disabled"
                            wire:target="clear"
                            class="min-h-9 cursor-pointer rounded border border-white/25 px-2 py-1 text-[10px] font-bold text-slate-200 hover:border-obrava-amarillo hover:text-obrava-amarillo disabled:opacity-50"
                            aria-label="Limpiar conversación con BRAVO">
                        Limpiar
                    </button>
                @endif
                @if ($mode !== 'page')
                <button type="button"
                        @click="open = false; $nextTick(() => $refs.launcher?.focus())"
                        class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded text-slate-200 hover:bg-white/10 hover:text-white"
                        aria-label="Cerrar chat con BRAVO">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/>
                    </svg>
                </button>
                @endif
            </div>
        </header>

        <div id="public-bravo-thread"
             @if (count($messages) > 0) x-init="$nextTick(() => $el.scrollTop = $el.scrollHeight)" @endif
             aria-live="polite"
             class="min-h-0 flex-1 space-y-3 overflow-y-auto bg-obrava-superficie px-4 py-4">
            @forelse ($messages as $index => $item)
                @php
                    $cards = collect($item['product_ids'] ?? [])
                        ->map(fn ($id) => $productCards[(int) $id] ?? null)
                        ->filter()
                        ->values();
                    $hasCards = $cards->isNotEmpty();
                @endphp
                <div wire:key="public-bravo-{{ $index }}" class="flex {{ $item['role'] === 'user' ? 'justify-end' : 'justify-start' }}">
                    @if ($item['role'] !== 'user')
                        <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}"
                             alt=""
                             class="mr-2 mt-1 h-7 w-7 shrink-0 rounded-full border border-obrava-linea object-cover">
                    @endif

                    <div class="min-w-0 rounded-lg px-3.5 py-2.5 text-sm shadow-xs {{ $item['role'] === 'user' ? 'max-w-[85%]' : 'max-w-[calc(100%-2.25rem)]' }} {{ $item['role'] === 'user' ? 'bg-obrava-amarillo text-obrava-azul' : 'border border-obrava-linea bg-white text-obrava-azul' }}">
                        <p class="whitespace-pre-line leading-relaxed">{!! nl2br(e($item['content'])) !!}</p>

                        @if ($hasCards)
                            <div class="mt-3 space-y-2 border-t border-obrava-linea/70 pt-3">
                                @foreach ($cards as $card)
                                    <div class="rounded-lg border border-obrava-linea bg-white" x-data="{ details: false }">
                                        <div class="flex items-center gap-2.5 p-2.5">
                                            <a href="{{ $card['url'] }}"
                                               class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-md border border-obrava-linea bg-obrava-superficie"
                                               aria-label="Ver ficha de {{ $card['name'] }}">
                                                @if ($card['image'])
                                                    <img src="{{ $card['image'] }}"
                                                         alt="{{ $card['name'] }}"
                                                         loading="lazy"
                                                         decoding="async"
                                                         class="h-full w-full object-contain p-1">
                                                @else
                                                    <x-category-icon :slug="$card['root_slug']" class="h-6 w-6 text-obrava-acero" />
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1">
                                                <a href="{{ $card['url'] }}" class="line-clamp-2 text-[13px] font-bold leading-snug text-obrava-azul hover:underline">
                                                    {{ $card['name'] }}
                                                </a>
                                                <p class="mt-0.5 truncate text-[11px] text-obrava-acero">
                                                    {{ $card['sku'] ?: 'S/C' }}@if ($card['brand']) · {{ $card['brand'] }}@endif
                                                </p>
                                                <p class="mt-0.5 text-xs font-extrabold text-obrava-azul">
                                                    @if ($card['price'] !== null)
                                                        ${{ number_format($card['price'], 0, ',', '.') }}
                                                        <span class="font-semibold text-obrava-acero">IVA incl.</span>
                                                    @else
                                                        <span class="font-semibold text-obrava-acero">Precio a confirmar</span>
                                                    @endif
                                                </p>
                                            </div>

                                            <x-badge :variant="$card['badge']" class="shrink-0 text-[9px]">{{ $card['availability'] }}</x-badge>
                                        </div>

                                        <div class="flex items-center justify-between gap-2 border-t border-obrava-linea/70 px-2.5 py-2">
                                            <button type="button"
                                                    @click="details = ! details"
                                                    :aria-expanded="details ? 'true' : 'false'"
                                                    class="inline-flex min-h-9 items-center gap-1 text-[11px] font-bold text-obrava-acero hover:text-obrava-azul">
                                                <span x-text="details ? 'Ocultar detalles' : 'Ver detalles'">Ver detalles</span>
                                                <svg class="h-3 w-3 transition-transform" :class="details ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path d="m6 9 6 6 6-6"/>
                                                </svg>
                                            </button>

                                            <div class="flex items-center gap-2">
                                                <a href="{{ $card['url'] }}"
                                                   class="inline-flex min-h-9 items-center text-[11px] font-bold text-obrava-azul underline decoration-obrava-linea underline-offset-4 hover:decoration-obrava-azul">
                                                    Ficha
                                                </a>
                                                <button type="button"
                                                        @click="$dispatch('quote-add', { productId: {{ $card['id'] }}, quantity: 1 })"
                                                        class="inline-flex min-h-9 items-center rounded bg-obrava-amarillo px-2.5 py-1.5 text-[11px] font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600"
                                                        aria-label="Agregar {{ $card['name'] }} a la cotización">
                                                    + Cotizar
                                                </button>
                                            </div>
                                        </div>

                                        <div x-show="details" x-cloak class="border-t border-obrava-linea/70 bg-obrava-superficie px-3 py-2.5">
                                            @if ($card['description'])
                                                <p class="text-[11px] leading-snug text-obrava-acero">{{ \Illuminate\Support\Str::limit($card['description'], 150) }}</p>
                                            @endif

                                            @if ($card['specs'] !== [])
                                                <dl class="mt-2 grid grid-cols-2 gap-x-2 gap-y-1 text-[11px]">
                                                    @foreach ($card['specs'] as $spec)
                                                        <div class="min-w-0">
                                                            <dt class="truncate font-semibold uppercase tracking-wide text-obrava-acero">{{ $spec['name'] }}</dt>
                                                            <dd class="truncate font-semibold text-obrava-azul">{{ $spec['value'] }}</dd>
                                                        </div>
                                                    @endforeach
                                                </dl>
                                            @endif

                                            <p class="mt-2 text-[11px] text-obrava-acero">
                                                Unidad: {{ $card['unit'] }}@if ($card['mpn']) · MPN: {{ $card['mpn'] }}@endif
                                            </p>
                                        </div>
                                    </div>
                                @endforeach

                                @if (! empty($item['query']))
                                    <a href="{{ route('catalogo', ['q' => $item['query']]) }}"
                                       class="inline-flex items-center gap-1 px-1 text-[11px] font-extrabold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4 hover:text-obrava-azul-800">
                                        Ver todos los resultados
                                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                                        </svg>
                                    </a>
                                @endif
                            </div>
                        @endif

                        @if (! empty($item['at']))
                            <p class="mt-1 text-[10px] font-medium {{ $item['role'] === 'user' ? 'text-obrava-azul/60' : 'text-obrava-acero' }}">{{ $item['at'] }}</p>
                        @endif
                    </div>
                </div>
            @empty
                <div class="space-y-3">
                    <div class="rounded-lg border border-obrava-linea bg-white p-4">
                        <p class="text-sm font-extrabold text-obrava-azul">¿Qué necesitas abastecer?</p>
                        <p class="mt-1 text-xs leading-relaxed text-obrava-acero">
                            Dime producto y cantidad; reviso el catálogo y te muestro opciones. Si ya tienes una lista, puedes subirla.
                        </p>
                    </div>

                    <p class="px-1 text-[11px] font-extrabold uppercase tracking-wider text-obrava-acero">Atajos</p>

                    <div class="grid gap-2">
                        @foreach (collect($guides)->take(3) as $guide)
                            <button type="button"
                                    wire:click="openGuide('{{ $guide['id'] }}')"
                                    class="group flex items-center gap-3 rounded-lg border border-obrava-linea bg-white p-3 text-left transition hover:border-obrava-azul hover:bg-obrava-superficie"
                                    aria-label="Ver {{ $guide['title'] }}">
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded bg-obrava-azul font-mono text-[11px] font-bold text-obrava-amarillo">
                                    {{ $loop->iteration }}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-xs font-extrabold text-obrava-azul">{{ $guide['title'] }}</span>
                                    <span class="mt-0.5 line-clamp-1 block text-[11px] leading-snug text-obrava-acero">{{ $guide['summary'] }}</span>
                                </span>
                                <svg class="h-4 w-4 shrink-0 text-obrava-acero group-hover:text-obrava-azul" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M3 12h17m-6-6 6 6-6 6"/>
                                </svg>
                            </button>
                        @endforeach
                    </div>

                    <a href="{{ route('rfq.public.create') }}"
                       class="block rounded-lg border border-obrava-linea bg-white px-3 py-2.5 text-center text-[11px] font-extrabold text-obrava-azul hover:border-obrava-azul hover:bg-obrava-superficie">
                        ¿Ya tienes la lista? Súbela acá →
                    </a>
                </div>
            @endforelse

            <div wire:loading wire:target="send" class="flex justify-start" role="status" aria-live="polite">
                <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}" alt="" class="mr-2 mt-1 h-7 w-7 shrink-0 rounded-full border border-obrava-linea object-cover">
                <div class="inline-flex items-center gap-2 rounded-lg border border-obrava-linea bg-white px-3 py-2 text-xs font-semibold text-obrava-acero">
                    <span class="inline-block h-2 w-2 animate-pulse rounded-full bg-obrava-amarillo"></span>
                    Buscando en el catálogo…
                </div>
            </div>
        </div>

        @if (count($messages) > 0)
            <div class="flex shrink-0 flex-wrap gap-1.5 border-t border-obrava-linea bg-white px-4 py-2">
                @foreach (collect($guides)->take(3) as $guide)
                    <button type="button"
                            wire:click="openGuide('{{ $guide['id'] }}')"
                            class="cursor-pointer rounded border border-obrava-linea px-2.5 py-1 text-[10px] font-bold text-obrava-azul hover:border-obrava-azul hover:bg-obrava-superficie"
                            aria-label="Ver {{ $guide['title'] }}">
                        {{ $guide['short'] }}
                    </button>
                @endforeach
                <a href="{{ route('guias.index') }}"
                   class="inline-flex items-center rounded px-2.5 py-1 text-[10px] font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-2 hover:text-obrava-azul-800">
                    Ver guías
                </a>
            </div>
        @endif

        @if ($error)
            <div role="alert" class="flex shrink-0 items-center justify-between gap-3 border-t border-red-200 bg-red-50 px-4 py-2.5 text-[11px] font-semibold text-red-800">
                <span>{{ $error }}</span>
                @if (trim($draft) !== '')
                    <button type="button"
                            wire:click="send"
                            wire:loading.attr="disabled"
                            wire:target="send"
                            class="shrink-0 cursor-pointer rounded border border-red-300 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide hover:bg-red-100 disabled:opacity-50">
                        Reintentar
                    </button>
                @endif
            </div>
        @endif

        @if ($canQuote)
            <div class="shrink-0 border-t border-obrava-linea bg-obrava-amarillo-50 px-4 py-3">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-[11px] leading-snug text-obrava-azul">
                        <strong>Genera una cotización referencial</strong><br>
                        Con precios netos de referencia; descuentos al registrar.
                    </p>
                    <button type="button"
                            wire:click="generateQuote"
                            wire:loading.attr="disabled"
                            wire:target="generateQuote"
                            class="inline-flex min-h-10 shrink-0 cursor-pointer items-center rounded-md bg-obrava-azul px-3.5 py-2 text-xs font-extrabold text-white hover:bg-obrava-azul-800 disabled:opacity-50">
                        <span wire:loading.remove wire:target="generateQuote">Generar cotización</span>
                        <span wire:loading wire:target="generateQuote">Generando…</span>
                    </button>
                </div>
            </div>
        @endif

        <form wire:submit="send" class="shrink-0 border-t border-obrava-linea bg-white px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
            <label for="public_bravo_message" class="sr-only">Mensaje para BRAVO</label>
            <div class="flex items-end gap-2">
                <textarea id="public_bravo_message"
                          x-ref="messageInput"
                          wire:model="draft"
                          rows="2"
                          maxlength="1000"
                          @keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.send(); }"
                          placeholder="Ej: necesito 20 cascos dieléctricos y 10 pares de guantes anticorte"
                          class="min-h-[3rem] w-full resize-y rounded-md border border-obrava-linea bg-obrava-superficie px-3 py-2.5 text-sm text-obrava-azul placeholder:text-obrava-acero focus:border-obrava-azul focus:bg-white focus:outline-none focus:ring-2 focus:ring-obrava-azul"></textarea>
                <button type="submit"
                        wire:loading.attr="disabled"
                        wire:target="send"
                        class="inline-flex h-12 min-w-12 shrink-0 cursor-pointer items-center justify-center rounded-md bg-obrava-azul px-4 text-xs font-extrabold text-white hover:bg-obrava-azul-800 disabled:opacity-50"
                        aria-label="Enviar mensaje a BRAVO">
                    <span wire:loading.remove wire:target="send">Enviar</span>
                    <span wire:loading wire:target="send" aria-hidden="true">…</span>
                </button>
            </div>
            @error('draft')
                <p class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>
            @enderror

            <details class="mt-2 text-[10px] leading-snug text-obrava-acero">
                <summary class="cursor-pointer font-semibold text-obrava-azul">Privacidad y alcance</summary>
                <p class="mt-1">
                    BRAVO puede equivocarse. Verifica productos, precios y plazos antes de confirmar.
                    {{ $aiActive ? 'Al enviar un mensaje aceptas el uso de IA para responder; no compartas datos sensibles.' : 'Chat informativo con respuestas guiadas; no compartas datos sensibles.' }}
                    ¿Buscas descuentos?
                    <a href="{{ $registration['url'] }}" class="font-bold text-obrava-azul underline">{{ $registration['label'] }}</a>.
                </p>
            </details>
        </form>
    </section>

    @if ($mode !== 'page')
    <button type="button"
            x-ref="launcher"
            x-show="!open"
            data-bravo-launcher
            aria-controls="public-bravo-chat-panel"
            :aria-expanded="open ? 'true' : 'false'"
            @click="open = true; $nextTick(() => $refs.messageInput?.focus())"
            class="ob-bravo-launcher inline-flex cursor-pointer items-center gap-2.5 rounded-full bg-obrava-azul py-2.5 pl-2.5 pr-4 text-white shadow-xl ring-2 ring-obrava-amarillo transition hover:bg-obrava-azul-800 motion-reduce:transition-none"
            aria-label="Abrir chat con BRAVO para cotizar o resolver dudas">
        <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}"
             alt=""
             class="h-9 w-9 rounded-full border-2 border-obrava-amarillo object-cover">
        <span class="text-left">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-obrava-amarillo">BRAVO IA</span>
            <span class="block text-xs font-extrabold">Cotiza o pregunta</span>
        </span>
    </button>
    @endif

    <script>
        if (! window.__obravaPublicChatBound) {
            window.__obravaPublicChatBound = true;
            document.addEventListener('livewire:init', () => {
                Livewire.on('public-bravo-message', () => {
                    const thread = document.getElementById('public-bravo-thread');
                    if (thread) {
                        thread.scrollTop = thread.scrollHeight;
                    }
                });

                Livewire.on('public-bravo-cleared', () => {
                    const thread = document.getElementById('public-bravo-thread');
                    if (thread) {
                        thread.scrollTop = 0;
                    }
                });
            });
        }
    </script>
</div>
