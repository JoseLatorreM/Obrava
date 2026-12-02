<x-filament-panels::page>
    @php
        $emitter = $this->emitter;
    @endphp

    <div class="rounded-lg border border-slate-300 bg-white p-4 text-sm dark:border-slate-700 dark:bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="font-bold text-slate-900 dark:text-white">
                    Estado Firma Electrónica SII:
                    @if ($emitter->hasValidCertificate())
                        <span class="text-emerald-600">VIGENTE ({{ $emitter->cert_subject_name }} · RUN {{ $emitter->cert_rut_titular }})</span>
                    @else
                        <span class="text-amber-600">PENDIENTE DE CARGA (.pfx)</span>
                    @endif
                </p>
                @if ($emitter->cert_expires_at)
                    <p class="text-xs text-slate-500">Vencimiento del certificado: {{ $emitter->cert_expires_at->format('d/m/Y') }} · Ambiente actual: <strong>{{ strtoupper($emitter->environment) }}</strong></p>
                    @if ($emitter->cert_expires_at->copy()->endOfDay()->lte(now()->addDays(30)))
                        <p class="text-xs font-semibold text-red-600">
                            El certificado vence en menos de 30 días. Renuévalo antes de seguir emitiendo.
                        </p>
                    @endif
                @endif
                <p class="text-xs text-slate-500">
                    Resolución SII: N° {{ $emitter->resolucion_numero }} del {{ $emitter->resolucion_fecha?->format('d/m/Y') ?? '—' }}
                    @if ($emitter->environment === 'certificacion')
                        · En certificación debe ser 0 y la fecha de postulación.
                    @endif
                </p>
            </div>
        </div>
    </div>

    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" color="warning">
                Guardar configuración SII
            </x-filament::button>
        </div>
    </form>

    @php
        $cafStatus = $this->cafStatus();
        $maxFolios = max(1, (int) config('sii.caf_request.max_folios', 200));
        $selectedCaf = $cafStatus[(int) $cafDteType] ?? null;
        $canRequestCaf = $selectedCaf['can_request'] ?? true;
    @endphp

    <div class="mt-6 rounded-lg border border-slate-300 bg-white p-4 text-sm dark:border-slate-700 dark:bg-slate-900">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-bold text-slate-900 dark:text-white">
                    Solicitud de folios CAF directamente al SII
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Usa el certificado digital cargado arriba. Si acabas de cargar o renovar el .pfx o cambiar el ambiente, guarda primero la configuración.
                    Para evitar racionamiento o bloqueos del SII, solo se permite pedir un CAF nuevo cuando quedan
                    <strong>1 o 0 folios</strong> del rango anterior del mismo tipo.
                </p>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-slate-500">
                    <tr>
                        <th class="pb-2 pr-4 font-medium">Tipo de documento</th>
                        <th class="pb-2 pr-4 font-medium">Folios disponibles</th>
                        <th class="pb-2 font-medium">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cafStatus as $row)
                        <tr class="border-t border-slate-200 dark:border-slate-700">
                            <td class="py-2 pr-4 text-slate-900 dark:text-white">{{ $row['label'] }}</td>
                            <td class="py-2 pr-4">
                                <span @class([
                                    'inline-flex rounded-full px-2 py-0.5 font-semibold',
                                    'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' => $row['remaining'] > 1,
                                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300' => $row['remaining'] <= 1,
                                ])>
                                    {{ $row['remaining'] }}
                                </span>
                            </td>
                            <td class="py-2 text-slate-500 dark:text-slate-400">{{ $row['message'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex flex-wrap items-end gap-3">
            <label class="flex min-w-56 flex-col gap-1">
                <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Tipo de documento</span>
                <select
                    wire:model.live="cafDteType"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/30 dark:border-slate-600 dark:bg-slate-800 dark:text-white"
                >
                    @foreach ($cafStatus as $row)
                        <option value="{{ $row['type'] }}" @selected((string) $row['type'] === $cafDteType)>
                            {{ $row['label'] }} · {{ $row['remaining'] }} disponibles
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="flex w-32 flex-col gap-1">
                <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Cantidad</span>
                <input
                    type="number"
                    min="1"
                    max="{{ $maxFolios }}"
                    value="{{ $cafQuantity }}"
                    wire:model="cafQuantity"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/30 dark:border-slate-600 dark:bg-slate-800 dark:text-white"
                >
            </label>

            <x-filament::button
                type="button"
                color="warning"
                wire:click="requestCaf"
                wire:confirm="¿Solicitar los folios indicados al SII para el tipo de documento seleccionado?"
                wire:loading.attr="disabled"
                wire:target="requestCaf"
                :disabled="! $canRequestCaf"
            >
                <span wire:loading.remove wire:target="requestCaf">Solicitar CAF al SII</span>
                <span wire:loading wire:target="requestCaf">Solicitando al SII…</span>
            </x-filament::button>
        </div>

        @if (! $canRequestCaf && $selectedCaf)
            <p class="mt-2 text-xs font-medium text-amber-600 dark:text-amber-400">
                Este tipo aún tiene {{ $selectedCaf['remaining'] }} folios disponibles. El botón se habilita cuando quede 1 o 0.
            </p>
        @endif

        <p class="mt-2 text-xs text-slate-500">
            Máximo {{ $maxFolios }} folios por solicitud. El SII puede autorizar menos de lo pedido según tu cupo de timbraje.
            La operación puede tardar hasta un minuto.
        </p>
    </div>
</x-filament-panels::page>
