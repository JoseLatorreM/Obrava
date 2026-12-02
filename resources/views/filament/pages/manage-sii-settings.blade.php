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
</x-filament-panels::page>
