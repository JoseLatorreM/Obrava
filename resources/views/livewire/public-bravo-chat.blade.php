<div x-data="{ open: false }"
     x-on:open-bravo-chat.window="open = true; $nextTick(() => $refs.messageInput?.focus())"
     @keydown.escape.window="open = false"
     class="fixed bottom-4 right-4 z-50 flex flex-col items-end gap-3 print:hidden">
    <section x-show="open"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-3"
             role="dialog"
             aria-label="Chat con BRAVO, asistente de abastecimiento"
             class="max-h-[calc(100dvh-2rem)] w-[calc(100vw-2rem)] max-w-md overflow-y-auto rounded-2xl border border-obrava-linea bg-white shadow-2xl">
        <header class="flex items-center justify-between gap-3 bg-obrava-azul px-4 py-3.5 text-white">
            <div class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}"
                     alt=""
                     class="h-10 w-10 shrink-0 rounded-full border-2 border-obrava-amarillo object-cover">
                <div class="min-w-0">
                    <p class="truncate text-sm font-extrabold">BRAVO · Asistente de abastecimiento</p>
                    <p class="text-[11px] font-semibold {{ $aiActive ? 'text-obrava-amarillo' : 'text-slate-300' }}">
                        {{ $aiActive ? 'En línea · responde con IA' : 'Modo guiado · información oficial' }}
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-1">
                @if (count($messages) > 0)
                    <button type="button"
                            wire:click="clear"
                            wire:loading.attr="disabled"
                            wire:target="clear"
                            class="cursor-pointer rounded border border-white/25 px-2 py-1 text-[10px] font-bold text-slate-200 hover:border-obrava-amarillo hover:text-obrava-amarillo disabled:opacity-50"
                            aria-label="Limpiar conversación con BRAVO">
                        Limpiar
                    </button>
                @endif
                <button type="button"
                        @click="open = false; $nextTick(() => $refs.launcher?.focus())"
                        class="cursor-pointer rounded p-1.5 text-slate-200 hover:bg-white/10 hover:text-white"
                        aria-label="Cerrar chat con BRAVO">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/>
                    </svg>
                </button>
            </div>
        </header>

        <div id="public-bravo-thread"
             @if (count($messages) > 0) x-init="$nextTick(() => $el.scrollTop = $el.scrollHeight)" @endif
             aria-live="polite"
             class="h-64 space-y-3 overflow-y-auto bg-obrava-superficie px-4 py-4 sm:h-72">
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

                    <div class="rounded-xl px-3.5 py-2.5 text-sm shadow-xs {{ $hasCards ? 'max-w-[92%]' : 'max-w-[85%]' }} {{ $item['role'] === 'user' ? 'bg-obrava-amarillo text-obrava-azul' : 'border border-obrava-linea bg-white text-obrava-azul' }}">
                        <p class="whitespace-pre-line leading-relaxed">{!! nl2br(e($item['content'])) !!}</p>

                        @if ($hasCards)
                            <div class="mt-3 space-y-2 border-t border-obrava-linea/70 pt-3">
                                @foreach ($cards as $card)
                                    <a href="{{ $card['url'] }}"
                                       class="group block overflow-hidden rounded-lg border border-obrava-linea bg-white transition-colors hover:border-obrava-azul focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-obrava-azul">
                                        <div class="flex items-center gap-2.5 p-2.5">
                                            <span class="grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-md border border-obrava-linea bg-obrava-superficie">
                                                @if ($card['image'])
                                                    <img src="{{ $card['image'] }}"
                                                         alt="{{ $card['name'] }}"
                                                         loading="lazy"
                                                         decoding="async"
                                                         class="h-full w-full object-contain p-1">
                                                @else
                                                    <x-category-icon :slug="$card['root_slug']" class="h-6 w-6 text-obrava-acero" />
                                                @endif
                                            </span>

                                            <span class="min-w-0 flex-1">
                                                <span class="line-clamp-2 block text-[11px] font-bold leading-snug text-obrava-azul">{{ $card['name'] }}</span>
                                                <span class="mt-0.5 block truncate text-[10px] text-obrava-acero">
                                                    {{ $card['sku'] ?: 'S/C' }}@if ($card['brand']) · {{ $card['brand'] }}@endif
                                                </span>
                                                <span class="mt-0.5 block text-[11px] font-extrabold text-obrava-azul">
                                                    @if ($card['price'] !== null)
                                                        ${{ number_format($card['price'], 0, ',', '.') }}
                                                        <span class="font-semibold text-obrava-acero">IVA incl.</span>
                                                    @else
                                                        <span class="font-semibold text-obrava-acero">Precio a confirmar</span>
                                                    @endif
                                                </span>
                                            </span>

                                            <span class="flex shrink-0 flex-col items-end gap-1">
                                                <x-badge :variant="$card['badge']" class="text-[9px]">{{ $card['availability'] }}</x-badge>
                                                <svg class="h-3.5 w-3.5 text-obrava-acero transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-obrava-azul" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path d="M5 12h14m-5-5 5 5-5 5"/>
                                                </svg>
                                            </span>
                                        </div>

                                        <div class="max-h-0 overflow-hidden border-t border-transparent opacity-0 transition-all duration-300 group-hover:max-h-[26rem] group-hover:border-obrava-linea group-hover:opacity-100 group-focus-within:max-h-[26rem] group-focus-within:border-obrava-linea group-focus-within:opacity-100">
                                            @if ($card['image'])
                                                <div class="border-b border-obrava-linea/70 bg-obrava-superficie">
                                                    <img src="{{ $card['image'] }}"
                                                         alt="{{ $card['name'] }}"
                                                         loading="lazy"
                                                         decoding="async"
                                                         class="mx-auto h-32 w-full object-contain p-3">
                                                </div>
                                            @endif

                                            <div class="space-y-1.5 px-3 py-2.5">
                                                @if ($card['description'])
                                                    <p class="text-[10px] leading-snug text-obrava-acero">{{ \Illuminate\Support\Str::limit($card['description'], 130) }}</p>
                                                @endif

                                                @if ($card['specs'] !== [])
                                                    <dl class="grid grid-cols-2 gap-x-2 gap-y-1 text-[10px]">
                                                        @foreach ($card['specs'] as $spec)
                                                            <div class="min-w-0">
                                                                <dt class="truncate font-semibold uppercase tracking-wide text-obrava-acero">{{ $spec['name'] }}</dt>
                                                                <dd class="truncate font-semibold text-obrava-azul">{{ $spec['value'] }}</dd>
                                                            </div>
                                                        @endforeach
                                                    </dl>
                                                @endif

                                                <p class="text-[10px] text-obrava-acero">
                                                    Unidad: {{ $card['unit'] }}@if ($card['mpn']) · MPN: {{ $card['mpn'] }}@endif
                                                </p>
                                                <p class="pt-0.5 text-[10px] font-extrabold text-obrava-azul">Ver ficha completa →</p>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach

                                @if (! empty($item['query']))
                                    <a href="{{ route('catalogo', ['q' => $item['query']]) }}"
                                       class="inline-flex items-center gap-1 px-1 text-[10px] font-extrabold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4 hover:text-obrava-azul-800">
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
                    <div class="rounded-xl border border-obrava-linea bg-white p-4">
                        <p class="text-sm font-extrabold text-obrava-azul">Hola, soy BRAVO</p>
                        <p class="mt-1 text-xs leading-relaxed text-obrava-acero">
                            Trabajo con EPP, altura, aseo y ferretería para empresas. Dime qué necesitas y te digo precio y
                            disponibilidad, sin vueltas. Si registras tu empresa, además accedes a descuentos.
                        </p>
                    </div>

                    <p class="px-1 text-[11px] font-extrabold uppercase tracking-wider text-obrava-acero">¿Te ayudo con algo de esto?</p>

                    <div class="grid gap-2">
                        @foreach ($guides as $guide)
                            <button type="button"
                                    wire:click="openGuide('{{ $guide['id'] }}')"
                                    class="group flex items-start gap-3 rounded-xl border border-obrava-linea bg-white p-3 text-left transition hover:border-obrava-azul hover:shadow-sm"
                                    aria-label="Ver {{ $guide['title'] }}">
                                <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-obrava-azul text-obrava-amarillo">
                                    <span class="font-mono text-[11px] font-bold">{{ $loop->iteration }}</span>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-xs font-extrabold text-obrava-azul">{{ $guide['title'] }}</span>
                                    <span class="mt-0.5 block text-[11px] leading-snug text-obrava-acero">{{ $guide['summary'] }}</span>
                                </span>
                                <svg class="ml-auto mt-1 h-4 w-4 shrink-0 text-obrava-acero group-hover:text-obrava-azul" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M3 12h17m-6-6 6 6-6 6"/>
                                </svg>
                            </button>
                        @endforeach
                    </div>

                    <a href="{{ route('rfq.public.create') }}"
                       class="block rounded-xl border border-obrava-linea bg-white px-3 py-2.5 text-center text-[11px] font-extrabold text-obrava-azul hover:border-obrava-azul hover:bg-obrava-superficie">
                        ¿Ya tienes la lista? Súbela acá →
                    </a>
                </div>
            @endforelse

            <div wire:loading wire:target="send" class="flex items-center gap-2 text-xs font-semibold text-obrava-acero">
                <span class="inline-block h-2 w-2 animate-pulse rounded-full bg-obrava-amarillo"></span>
                Buscando en el catálogo…
            </div>
        </div>

        @if (count($messages) > 0)
            <div class="flex gap-1.5 overflow-x-auto border-t border-obrava-linea bg-white px-4 py-2">
                @foreach ($guides as $guide)
                    <button type="button"
                            wire:click="openGuide('{{ $guide['id'] }}')"
                            class="shrink-0 cursor-pointer rounded-full border border-obrava-linea px-2.5 py-1 text-[10px] font-bold text-obrava-azul hover:border-obrava-azul hover:bg-obrava-superficie"
                            aria-label="Ver {{ $guide['title'] }}">
                        {{ $guide['short'] }}
                    </button>
                @endforeach
            </div>
        @endif

        @if ($error)
            <div role="alert" class="border-t border-red-200 bg-red-50 px-4 py-2.5 text-[11px] font-semibold text-red-800">
                {{ $error }}
            </div>
        @endif

        @if ($canQuote)
            <div class="border-t border-obrava-linea bg-obrava-amarillo-50 px-4 py-3">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-[11px] leading-snug text-obrava-azul">
                        <strong>Genera una cotización referencial</strong><br>
                        Con precios netos de referencia; descuentos al registrar.
                    </p>
                    <button type="button"
                            wire:click="generateQuote"
                            wire:loading.attr="disabled"
                            wire:target="generateQuote"
                            class="inline-flex shrink-0 cursor-pointer items-center rounded-lg bg-obrava-azul px-3.5 py-2 text-xs font-extrabold text-white hover:bg-obrava-azul-800 disabled:opacity-50">
                        <span wire:loading.remove wire:target="generateQuote">Generar cotización</span>
                        <span wire:loading wire:target="generateQuote">Generando…</span>
                    </button>
                </div>
            </div>
        @endif

        <form wire:submit="send" class="border-t border-obrava-linea bg-white px-4 py-3.5">
            <label for="public_bravo_message" class="sr-only">Mensaje para BRAVO</label>
            <div class="flex items-end gap-2">
                <textarea id="public_bravo_message"
                          x-ref="messageInput"
                          wire:model="draft"
                          rows="2"
                          maxlength="1000"
                          placeholder="Ej: necesito 20 cascos dieléctricos y 10 pares de guantes anticorte"
                          class="min-h-[3rem] w-full resize-y rounded-lg border border-obrava-linea bg-obrava-superficie px-3 py-2.5 text-sm text-obrava-azul placeholder-obrava-acero focus:border-obrava-azul focus:bg-white focus:outline-none focus:ring-2 focus:ring-obrava-azul"></textarea>
                <button type="submit"
                        wire:loading.attr="disabled"
                        wire:target="send"
                        class="inline-flex h-[3rem] shrink-0 cursor-pointer items-center rounded-lg bg-obrava-azul px-4 text-xs font-extrabold text-white hover:bg-obrava-azul-800 disabled:opacity-50"
                        aria-label="Enviar mensaje a BRAVO">
                    Enviar
                </button>
            </div>
            @error('draft')
                <p class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>
            @enderror
            <p class="mt-2 text-[10px] leading-snug text-obrava-acero">
                BRAVO puede equivocarse. Verifica productos, precios y plazos antes de confirmar.
                {{ $aiActive ? 'Al enviar un mensaje aceptas el uso de IA para responder; no compartas datos sensibles.' : 'Chat informativo con respuestas guiadas; no compartas datos sensibles.' }}
                ¿Buscas descuentos?
                <a href="{{ $registration['url'] }}" class="font-bold text-obrava-azul underline">{{ $registration['label'] }}</a>.
            </p>
        </form>
    </section>

    <button type="button"
            x-ref="launcher"
            x-show="!open"
            data-bravo-launcher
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
