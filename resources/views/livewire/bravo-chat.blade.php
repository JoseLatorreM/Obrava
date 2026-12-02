@php($aiActive = \App\Support\AiStatus::enabled())

<div class="overflow-hidden rounded-lg border border-[#CBD5E1] bg-white">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#CBD5E1] bg-[#0B1F3B] px-5 py-4 text-white">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}"
                 alt="BRAVO"
                 class="h-11 w-11 rounded-full border-2 border-[#F4C542] object-cover">
            <div>
                <p class="text-sm font-extrabold">BRAVO · Asistente de abastecimiento</p>
                <p class="text-[11px] font-semibold {{ $aiActive ? 'text-[#F4C542]' : 'text-slate-300' }}">
                    {{ $aiActive ? 'MiniMax conectado · '.\App\Support\AiStatus::model() : 'Modo determinístico · IA no configurada' }}
                </p>
            </div>
        </div>

        <button type="button"
                wire:click="clear"
                wire:loading.attr="disabled"
                wire:target="clear"
                class="cursor-pointer rounded border border-white/25 px-3 py-1.5 text-[11px] font-bold text-slate-200 hover:border-[#F4C542] hover:text-[#F4C542] disabled:opacity-50">
            Limpiar conversación
        </button>
    </div>

    <div id="bravo-thread"
         x-data
         x-init="$nextTick(() => $el.scrollTop = $el.scrollHeight)"
         class="h-[28rem] space-y-4 overflow-y-auto bg-[#F8FAFC] px-4 py-5 sm:px-5">
        @forelse ($messages as $index => $item)
            <div wire:key="bravo-msg-{{ $index }}" class="flex {{ $item['role'] === 'user' ? 'justify-end' : 'justify-start' }}">
                @if ($item['role'] !== 'user')
                    <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}"
                         alt="BRAVO"
                         class="mr-2 mt-1 h-8 w-8 shrink-0 rounded-full border border-[#CBD5E1] object-cover">
                @endif

                <div class="max-w-[85%] rounded-lg px-4 py-2.5 text-sm shadow-xs {{ $item['role'] === 'user' ? 'bg-[#F4C542] text-[#0B1F3B]' : 'border border-[#CBD5E1] bg-white text-[#0B1F3B]' }}">
                    <p class="whitespace-pre-line leading-relaxed">{!! nl2br(e($item['content'])) !!}</p>
                    @if ($item['at'])
                        <p class="mt-1 text-[10px] font-medium {{ $item['role'] === 'user' ? 'text-[#0B1F3B]/60' : 'text-[#64748B]' }}">{{ $item['at'] }}</p>
                    @endif
                </div>
            </div>
        @empty
            <div class="mx-auto max-w-lg rounded-lg border border-[#CBD5E1] bg-white p-5 text-center">
                <p class="text-sm font-extrabold text-[#0B1F3B]">Hola, soy BRAVO</p>
                <p class="mt-1 text-xs text-[#64748B]">
                    Te ayudo a encontrar insumos, revisar tus órdenes o preparar un requerimiento.
                    Nunca invento precios ni stock: uso solo el catálogo y tus datos reales.
                </p>
                <div class="mt-3 flex flex-wrap justify-center gap-2">
                    <button type="button" wire:click="useSuggestion('Busca cascos dieléctricos para faena')" class="cursor-pointer rounded-full border border-[#CBD5E1] px-3 py-1.5 text-[11px] font-bold text-[#0B1F3B] hover:border-[#0B1F3B]">Buscar cascos dieléctricos</button>
                    <button type="button" wire:click="useSuggestion('¿Qué órdenes tengo pendientes?')" class="cursor-pointer rounded-full border border-[#CBD5E1] px-3 py-1.5 text-[11px] font-bold text-[#0B1F3B] hover:border-[#0B1F3B]">Ver órdenes pendientes</button>
                    <button type="button" wire:click="useSuggestion('Necesito cotizar 20 unidades de guantes anticorte')" class="cursor-pointer rounded-full border border-[#CBD5E1] px-3 py-1.5 text-[11px] font-bold text-[#0B1F3B] hover:border-[#0B1F3B]">Preparar un requerimiento</button>
                </div>
            </div>
        @endforelse

        <div wire:loading wire:target="send" class="flex items-center gap-2 text-xs font-semibold text-[#64748B]">
            <span class="inline-block h-2 w-2 animate-pulse rounded-full bg-[#F4C542]"></span>
            BRAVO está analizando el catálogo y tus datos…
        </div>
    </div>

    @if ($error)
        <div role="alert" class="border-t border-red-200 bg-red-50 px-5 py-3 text-xs font-semibold text-red-800">
            {{ $error }}
        </div>
    @endif

    @if (count($messages) > 0 && (auth()->user()?->activeMembership()?->role->canCreateRfq() ?? false))
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#CBD5E1] bg-[#FFF7D9] px-4 py-3 sm:px-5">
            <p class="text-[11px] font-medium text-[#64748B]">
                BRAVO puede convertir esta conversación en un requerimiento editable para el Cotizador.
            </p>
            <button type="button"
                    wire:click="sendToQuoter"
                    wire:loading.attr="disabled"
                    wire:target="sendToQuoter"
                    class="cursor-pointer inline-flex items-center rounded-lg bg-[#F4C542] px-4 py-2 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834] disabled:opacity-50">
                <span wire:loading.remove wire:target="sendToQuoter">Preparar cotización →</span>
                <span wire:loading wire:target="sendToQuoter">Preparando…</span>
            </button>
        </div>
    @endif

    <form wire:submit="send" class="border-t border-[#CBD5E1] bg-white px-4 py-4 sm:px-5">
        <label for="bravo_message" class="sr-only">Mensaje para BRAVO</label>
        <div class="flex items-end gap-2">
            <textarea id="bravo_message"
                      wire:model="draft"
                      rows="2"
                      maxlength="2000"
                      placeholder="Escribe tu consulta: producto, medida, cantidad u orden…"
                      class="min-h-[3rem] w-full resize-y rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2.5 text-sm text-[#0B1F3B] placeholder-[#64748B] focus:border-[#0B1F3B] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#F4C542]"></textarea>
            <button type="submit"
                    wire:loading.attr="disabled"
                    wire:target="send"
                    class="cursor-pointer inline-flex h-[3rem] shrink-0 items-center rounded-lg bg-[#0B1F3B] px-5 text-xs font-extrabold text-white hover:bg-slate-800 disabled:opacity-50">
                Enviar
            </button>
        </div>
        <p class="mt-2 text-[11px] text-[#64748B]">
            BRAVO puede equivocarse. Verifica precios, stock y plazos antes de confirmar una cotización.
        </p>
        @error('draft')
            <p class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>
        @enderror
    </form>
</div>

<script>
    document.addEventListener('livewire:init', () => {
        Livewire.on('bravo-message-added', () => {
            const thread = document.getElementById('bravo-thread');
            if (thread) {
                thread.scrollTop = thread.scrollHeight;
            }
        });
    });
</script>
