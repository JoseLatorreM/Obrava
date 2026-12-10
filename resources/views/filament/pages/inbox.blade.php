<x-filament-panels::page>
    <style>
        .obx-wrap { display: grid; grid-template-columns: 24rem minmax(0, 1fr); min-height: 32rem; overflow: hidden; border: 1px solid #e2e8f0; border-radius: .75rem; background: #fff; }
        .obx-wrap > * { min-width: 0; }
        .obx-side { display: flex; flex-direction: column; min-height: 0; max-height: calc(100dvh - 11rem); border-right: 1px solid #e2e8f0; }
        .obx-toolbar { display: flex; align-items: center; gap: .5rem; padding: .6rem .75rem; border-bottom: 1px solid #e2e8f0; }
        .obx-search { flex: 1; min-width: 0; border: 1px solid #cbd5e1; border-radius: .5rem; background: #f8fafc; padding: .4rem .6rem; font-size: .85rem; color: #0f172a; }
        .obx-search:focus { outline: none; border-color: #2563eb; background: #fff; }
        .obx-iconbtn { display: grid; place-items: center; width: 2.25rem; height: 2.25rem; flex: 0 0 auto; border: 1px solid #cbd5e1; border-radius: .5rem; background: #fff; color: #475569; cursor: pointer; }
        .obx-iconbtn:hover { background: #f8fafc; }
        .obx-iconbtn:disabled { opacity: .5; cursor: default; }
        .obx-list { flex: 1; min-height: 0; overflow-y: auto; scrollbar-gutter: stable; }
        .obx-row { display: flex; width: 100%; gap: .75rem; padding: .75rem; text-align: left; background: none; border: 0; border-bottom: 1px solid #f1f5f9; cursor: pointer; }
        .obx-row:hover { background: #f8fafc; }
        .obx-row--active { background: #eff6ff; }
        .obx-avatar { position: relative; flex: 0 0 auto; display: grid; place-items: center; width: 2.25rem; height: 2.25rem; border-radius: 999px; background: #e2e8f0; color: #334155; font-size: .75rem; font-weight: 700; }
        .obx-dot { position: absolute; top: -2px; right: -2px; width: .6rem; height: .6rem; border-radius: 999px; background: #2563eb; box-shadow: 0 0 0 2px #fff; }
        .obx-rowbody { flex: 1; min-width: 0; }
        .obx-rowtop { display: flex; align-items: baseline; justify-content: space-between; gap: .5rem; }
        .obx-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .85rem; font-weight: 600; color: #0f172a; }
        .obx-name--unread { font-weight: 800; }
        .obx-date { flex: 0 0 auto; font-size: .7rem; color: #94a3b8; }
        .obx-subject { display: block; margin-top: .15rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .78rem; font-weight: 600; color: #334155; }
        .obx-snippet { display: block; margin-top: .15rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .72rem; color: #94a3b8; }
        .obx-empty { padding: 1.5rem; text-align: center; font-size: .8rem; color: #64748b; }
        .obx-main { display: flex; flex-direction: column; min-height: 0; max-height: calc(100dvh - 11rem); }
        .obx-head { display: flex; align-items: flex-start; justify-content: space-between; gap: .75rem; padding: .75rem 1rem; border-bottom: 1px solid #e2e8f0; }
        .obx-title { margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 1rem; font-weight: 700; color: #0f172a; }
        .obx-meta { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .5rem; margin-top: .3rem; font-size: .75rem; color: #64748b; }
        .obx-chip { display: inline-block; padding: .1rem .5rem; border-radius: 999px; font-size: .68rem; font-weight: 600; background: #f1f5f9; color: #475569; }
        .obx-chip--open { background: #ecfdf5; color: #047857; }
        .obx-btn { border: 1px solid #cbd5e1; border-radius: .5rem; background: #fff; padding: .25rem .6rem; font-size: .7rem; font-weight: 600; color: #475569; cursor: pointer; }
        .obx-btn:hover { background: #f8fafc; }
        .obx-thread { flex: 1; min-height: 0; overflow-y: auto; display: flex; flex-direction: column; gap: 1rem; padding: 1rem; background: #f8fafc; scrollbar-gutter: stable; }
        .obx-msg { overflow: hidden; border: 1px solid #e2e8f0; border-radius: .75rem; background: #fff; }
        .obx-msg--out { border-left: 4px solid #2563eb; }
        .obx-msghead { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .5rem 1rem; border-bottom: 1px solid #f1f5f9; }
        .obx-sender { display: flex; align-items: center; gap: .5rem; min-width: 0; }
        .obx-sender .obx-avatar { width: 1.75rem; height: 1.75rem; font-size: .65rem; }
        .obx-sender strong { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .75rem; color: #1e293b; }
        .obx-sender small { display: block; font-size: .68rem; color: #94a3b8; }
        .obx-msgtime { flex: 0 0 auto; font-size: .68rem; color: #94a3b8; }
        .obx-msgbody { padding: .75rem 1rem; font-size: .85rem; line-height: 1.6; color: #334155; white-space: pre-line; overflow-wrap: anywhere; }
        .obx-composer { border-top: 1px solid #e2e8f0; background: #fff; padding: .75rem 1rem; }
        .obx-textarea { width: 100%; resize: vertical; border: 1px solid #cbd5e1; border-radius: .5rem; padding: .5rem .625rem; font-family: inherit; font-size: .85rem; color: #1e293b; }
        .obx-textarea:focus { outline: none; border-color: #2563eb; }
        .obx-composerbar { display: flex; align-items: center; justify-content: space-between; margin-top: .5rem; }
        .obx-attach { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-top: .5rem; }
        .obx-filelabel { display: inline-flex; align-items: center; gap: .35rem; border: 1px solid #cbd5e1; border-radius: .5rem; background: #fff; padding: .3rem .6rem; font-size: .72rem; font-weight: 600; color: #475569; cursor: pointer; }
        .obx-filelabel:hover { background: #f8fafc; }
        .obx-filelabel input { display: none; }
        .obx-filecount { font-size: .7rem; color: #64748b; }
        .obx-atts { display: flex; flex-wrap: wrap; gap: .35rem; padding: 0 1rem .75rem; }
        .obx-at { display: inline-flex; align-items: center; gap: .25rem; border-radius: 999px; background: #f1f5f9; padding: .15rem .55rem; font-size: .7rem; color: #475569; text-decoration: none; }
        .obx-at:hover { background: #e2e8f0; color: #0f172a; }
        .dark .obx-filelabel { background: #1e293b; border-color: #475569; color: #cbd5e1; }
        .dark .obx-at { background: #1e293b; color: #cbd5e1; }
        .obx-hint { font-size: .68rem; color: #94a3b8; }
        .obx-send { display: inline-flex; align-items: center; gap: .4rem; border: 0; border-radius: .5rem; background: #2563eb; padding: .5rem .9rem; font-size: .78rem; font-weight: 700; color: #fff; cursor: pointer; }
        .obx-send:hover { background: #1d4ed8; }
        .obx-send:disabled { opacity: .6; cursor: default; }
        .obx-error { margin-top: .25rem; font-size: .7rem; font-weight: 600; color: #dc2626; }
        .obx-blank { display: flex; flex: 1; flex-direction: column; align-items: center; justify-content: center; padding: 2rem; text-align: center; }
        .obx-blank p { margin: .25rem 0 0; font-size: .8rem; color: #64748b; }
        .obx-blank strong { font-size: .85rem; color: #334155; }
        .dark .obx-wrap { background: #0f172a; border-color: #334155; }
        .dark .obx-side, .dark .obx-toolbar, .dark .obx-head, .dark .obx-composer { border-color: #334155; }
        .dark .obx-search, .dark .obx-textarea { background: #1e293b; border-color: #475569; color: #e2e8f0; }
        .dark .obx-row { border-color: #1e293b; }
        .dark .obx-row:hover, .dark .obx-row--active { background: #1e293b; }
        .dark .obx-name, .dark .obx-title { color: #f1f5f9; }
        .dark .obx-subject { color: #cbd5e1; }
        .dark .obx-thread { background: #0b1220; }
        .dark .obx-msg { background: #0f172a; border-color: #334155; }
        .dark .obx-msghead { border-color: #1e293b; }
        .dark .obx-msgbody, .dark .obx-sender strong, .dark .obx-blank strong { color: #e2e8f0; }
        .dark .obx-composer { background: #0f172a; }
        .dark .obx-at { background: #1e293b; color: #cbd5e1; }
        .dark .obx-at:hover { background: #334155; color: #f1f5f9; }
        .dark .obx-avatar { background: #334155; color: #e2e8f0; }
        .dark .obx-btn { background: #1e293b; border-color: #475569; color: #cbd5e1; }
        @media (max-width: 1023px) {
            .obx-wrap { grid-template-columns: 1fr; }
            .obx-side, .obx-main { max-height: none; }
            .obx-side { border-right: 0; border-bottom: 1px solid #e2e8f0; }
            .obx-list { max-height: 20rem; }
            .obx-thread { max-height: 28rem; }
        }
    </style>

    @php
        $threads = $this->threads();
        $thread = $this->selectedThread();
    @endphp

    <div class="obx-wrap">
        <aside class="obx-side">
            <div class="obx-toolbar">
                <input
                    type="search"
                    class="obx-search"
                    wire:model.live.debounce.400ms="search"
                    placeholder="Buscar remitente o asunto…"
                >
                <button type="button" class="obx-iconbtn" wire:click="syncNow" wire:loading.attr="disabled" wire:target="syncNow" title="Buscar correos nuevos">
                    <svg wire:loading.remove wire:target="syncNow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M4 4v6h6M20 20v-6h-6"/>
                        <path d="M20 9A8 8 0 0 0 6.6 6.6L4 9m16 6-2.6 2.4A8 8 0 0 1 4 15"/>
                    </svg>
                    <svg wire:loading wire:target="syncNow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-opacity=".25"/>
                        <path d="M21 12a9 9 0 0 0-9-9"/>
                    </svg>
                </button>
            </div>

            <div class="obx-list">
                @forelse ($threads as $item)
                    @php
                        $address = $item->contact?->email ?? $item->messages->first()?->from_email ?? '?';
                        $name = $item->contact?->name ?: ($item->contact?->company_name ?: $address);
                        $last = $item->messages->last();
                        $snippet = $last
                            ? \Illuminate\Support\Str::limit(trim($last->body_text ?: strip_tags((string) $last->body_html)), 70)
                            : '';
                        $isActive = $selectedThreadId === $item->id;
                        $isUnread = $item->unread_count > 0;
                    @endphp

                    <button
                        type="button"
                        wire:key="thread-{{ $item->id }}"
                        wire:click="selectThread({{ $item->id }})"
                        class="obx-row @if ($isActive) obx-row--active @endif"
                    >
                        <span class="obx-avatar">
                            {{ mb_strtoupper(mb_substr($address, 0, 1)) }}
                            @if ($isUnread)
                                <span class="obx-dot"></span>
                            @endif
                        </span>

                        <span class="obx-rowbody">
                            <span class="obx-rowtop">
                                <span class="obx-name @if ($isUnread) obx-name--unread @endif">{{ $name }}</span>
                                <span class="obx-date">{{ $item->last_message_at?->format('d/m') }}</span>
                            </span>
                            <span class="obx-subject">{{ $item->subject }}</span>
                            <span class="obx-snippet">{{ $snippet }}</span>
                        </span>
                    </button>
                @empty
                    <div class="obx-empty">
                        <strong>No hay conversaciones</strong>
                        <p>{{ trim($search) !== '' ? 'Prueba con otra búsqueda.' : 'Cuando alguien responda a ventas@obrava.cl aparecerá acá.' }}</p>
                    </div>
                @endforelse
            </div>
        </aside>

        <section class="obx-main">
            @if ($thread)
                <header class="obx-head">
                    <div style="min-width:0">
                        <h2 class="obx-title">{{ $thread->subject }}</h2>
                        <div class="obx-meta">
                            <span>{{ $thread->contact?->email ?? $thread->messages->first()?->from_email }}</span>
                            @if ($thread->campaign)
                                <span class="obx-chip">Campaña: {{ $thread->campaign->name }}</span>
                            @endif
                            <span class="obx-chip @if ($thread->status->value === 'open') obx-chip--open @endif">{{ $thread->status->label() }}</span>
                        </div>
                    </div>

                    <button type="button" class="obx-btn" wire:click="toggleThread">
                        {{ $thread->status->value === 'open' ? 'Cerrar hilo' : 'Reabrir hilo' }}
                    </button>
                </header>

                <div class="obx-thread">
                    @foreach ($thread->messages as $message)
                        @php
                            $outbound = $message->direction->value === 'outbound';
                            $when = $message->received_at ?? $message->sent_at;
                            $text = $message->body_text ?: strip_tags((string) $message->body_html);
                        @endphp

                        <article class="obx-msg @if ($outbound) obx-msg--out @endif">
                            <div class="obx-msghead">
                                <div class="obx-sender">
                                    <span class="obx-avatar">{{ mb_strtoupper(mb_substr($outbound ? 'Obrava' : $message->from_email, 0, 1)) }}</span>
                                    <div style="min-width:0">
                                        <strong>{{ $outbound ? 'OBRAVA (tú)' : ($message->from_name ?: $message->from_email) }}</strong>
                                        <small>{{ $outbound ? 'para '.($message->to_email ?? 'contacto') : 'para ventas@obrava.cl' }}</small>
                                    </div>
                                </div>
                                <span class="obx-msgtime">{{ $when?->format('d/m/Y H:i') }}</span>
                            </div>

                            <div class="obx-msgbody">{{ $text }}</div>

                            @if (! empty($message->attachments) && is_array($message->attachments))
                                <div class="obx-atts">
                                    @foreach ($message->attachments as $attachmentIndex => $attachment)
                                        <a
                                            class="obx-at"
                                            href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('email.attachment', now()->addHours(12), ['message' => $message->id, 'index' => $attachmentIndex]) }}"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path d="m21.4 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.2-9.19a4 4 0 0 1 5.65 5.66l-9.2 9.19a2 2 0 0 1-2.82-2.83l8.49-8.48"/>
                                            </svg>
                                            {{ $attachment['name'] ?? 'adjunto' }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                <footer class="obx-composer">
                    <textarea class="obx-textarea" rows="3" wire:model="replyBody" placeholder="Escribe tu respuesta…"></textarea>

                    @error('replyBody')
                        <p class="obx-error">{{ $message }}</p>
                    @enderror

                    <div class="obx-attach">
                        <label class="obx-filelabel">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m21.4 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.2-9.19a4 4 0 0 1 5.65 5.66l-9.2 9.19a2 2 0 0 1-2.82-2.83l8.49-8.48"/>
                            </svg>
                            Adjuntar archivo
                            <input
                                type="file"
                                wire:model="files"
                                multiple
                                accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx"
                            >
                        </label>

                        @if (count($files))
                            <span class="obx-filecount">{{ count($files) }} archivo(s) listo(s)</span>
                        @endif

                        <span wire:loading wire:target="files" class="obx-filecount">Subiendo…</span>
                    </div>

                    @error('files.*')
                        <p class="obx-error">{{ $message }}</p>
                    @enderror

                    <div class="obx-composerbar">
                        <span class="obx-hint">Sale desde ventas@obrava.cl · responde al hilo original</span>
                        <button type="button" class="obx-send" wire:click="sendReply" wire:loading.attr="disabled" wire:target="sendReply">
                            <svg wire:loading wire:target="sendReply" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" stroke-opacity=".25"/>
                                <path d="M21 12a9 9 0 0 0-9-9"/>
                            </svg>
                            Enviar respuesta
                        </button>
                    </div>
                </footer>
            @else
                <div class="obx-blank">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.6" aria-hidden="true">
                        <path d="M3 7.5 12 13l9-5.5"/>
                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                    </svg>
                    <strong>Ninguna conversación seleccionada</strong>
                    <p>Elige un correo de la lista o pulsa actualizar para buscar respuestas nuevas.</p>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
