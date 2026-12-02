<?php

namespace App\Services\Sii;

use App\Models\SiiCaf;
use App\Models\SiiEmitter;
use App\Services\AuditLogger;
use DomainException;
use Illuminate\Support\Carbon;

/**
 * Carga y entrega folios CAF validando que correspondan al emisor y al
 * ambiente activo.
 */
class SiiCafService
{
    public function __construct(
        private readonly SiiBilling $billing,
        private readonly SiiEmitterService $emitters,
        private readonly AuditLogger $audit,
    ) {}

    public function registerCafXml(
        string $xmlContent,
        string $environment = 'certificacion',
        ?int $uploadedBy = null,
    ): SiiCaf {
        $cafEntity = $this->billing->package()
            ->getIdentifierComponent()
            ->getCafLoaderWorker()
            ->load($xmlContent);

        $cafData = $cafEntity->toArray();
        $rutEmisor = $this->emitters->normalizeRut((string) ($cafData['emisor']['rut'] ?? ''));
        $dteType = (int) ($cafData['tipo_documento'] ?? 0);
        $desde = (int) ($cafData['folio_desde'] ?? 0);
        $hasta = (int) ($cafData['folio_hasta'] ?? 0);

        if ($dteType <= 0 || $desde <= 0 || $hasta < $desde) {
            throw new DomainException('El archivo CAF XML no contiene un rango válido de folios SII.');
        }

        if ((int) ($cafData['idk'] ?? 0) === 666 && app()->isProduction()) {
            throw new DomainException('El CAF tiene IDK 666 (prueba local) y no puede usarse en producción.');
        }

        $this->assertEnvironmentMatches($cafData['certificacion'] ?? null, $environment);
        $this->assertEmitterMatches($rutEmisor);

        $existing = SiiCaf::query()
            ->where('environment', $environment)
            ->where('dte_type', $dteType)
            ->where('rut_emisor', $rutEmisor)
            ->where('folio_desde', $desde)
            ->first();

        if ($existing && $existing->next_folio > $desde) {
            throw new DomainException("El CAF {$dteType} desde folio {$desde} ya tiene folios emitidos. Carga un rango nuevo en vez de reemplazarlo.");
        }

        $caf = SiiCaf::updateOrCreate(
            [
                'environment' => $environment,
                'dte_type' => $dteType,
                'rut_emisor' => $rutEmisor,
                'folio_desde' => $desde,
            ],
            [
                'folio_hasta' => $hasta,
                'next_folio' => $desde,
                'authorized_date' => ! empty($cafData['fecha_autorizacion']) ? (string) $cafData['fecha_autorizacion'] : null,
                'expires_date' => $this->expirationDate($cafData),
                'xml_encrypted' => $xmlContent,
                'is_active' => true,
                'uploaded_by' => $uploadedBy,
            ]
        );

        $this->audit->log(
            eventType: 'sii.caf_registered',
            auditable: $caf,
            after: [
                'environment' => $environment,
                'dte_type' => $dteType,
                'folio_desde' => $desde,
                'folio_hasta' => $hasta,
            ],
            actorId: $uploadedBy,
        );

        return $caf;
    }

    /**
     * Bloquea el CAF, entrega el folio actual y avanza al siguiente.
     *
     * @return array{0: SiiCaf, 1: int}
     */
    public function allocateNextFolio(SiiEmitter $emitter, int $dteType): array
    {
        $rutEmisor = $this->emitters->normalizeRut($emitter->rut_emisor);

        $caf = SiiCaf::query()
            ->where('environment', $emitter->environment)
            ->where('dte_type', $dteType)
            ->where('rut_emisor', $rutEmisor)
            ->where('is_active', true)
            ->whereColumn('next_folio', '<=', 'folio_hasta')
            ->where(static function ($query): void {
                $query->whereNull('expires_date')
                    ->orWhereDate('expires_date', '>=', now()->toDateString());
            })
            ->orderBy('folio_desde')
            ->lockForUpdate()
            ->first();

        if (! $caf || ! $caf->isUsable()) {
            throw new DomainException("No hay folios CAF vigentes disponibles para DTE {$dteType} en ambiente [{$emitter->environment}] (RUT {$rutEmisor}). Solicítalos al SII en Administración → Facturación SII o carga el XML manualmente.");
        }

        $allocatedFolio = $caf->next_folio;
        $next = $allocatedFolio + 1;

        $caf->update([
            'next_folio' => $next,
            'is_active' => $next <= $caf->folio_hasta,
        ]);

        return [$caf, $allocatedFolio];
    }

    /**
     * @param  array<string, mixed>  $cafData
     */
    private function expirationDate(array $cafData): ?string
    {
        if (! empty($cafData['fecha_vencimiento'])) {
            return (string) $cafData['fecha_vencimiento'];
        }

        if (empty($cafData['fecha_autorizacion'])) {
            return null;
        }

        // Los folios del SII vencen a los 6 meses de su autorización.
        return Carbon::parse((string) $cafData['fecha_autorizacion'])->addMonthsNoOverflow(6)->toDateString();
    }

    private function assertEnvironmentMatches(int|string|null $cafEnvironment, string $requested): void
    {
        // Un CAF con IDK 666 es de prueba local y no declara ambiente.
        if ($cafEnvironment === null) {
            return;
        }

        $expected = (int) $cafEnvironment === 1 ? 'certificacion' : 'produccion';

        if ($expected !== $requested) {
            throw new DomainException("El CAF pertenece al ambiente [{$expected}] y se está cargando como [{$requested}]. Descarga el CAF del ambiente correcto.");
        }
    }

    private function assertEmitterMatches(string $rutEmisor): void
    {
        if ($rutEmisor === '') {
            return;
        }

        try {
            $emitterRut = $this->emitters->normalizeRut($this->emitters->activeEmitter()->rut_emisor);
        } catch (DomainException) {
            return;
        }

        if ($emitterRut === '') {
            return;
        }

        if ($rutEmisor !== $emitterRut) {
            throw new DomainException("El CAF pertenece al RUT {$rutEmisor} y el emisor activo es {$emitterRut}. Carga el CAF de la misma empresa.");
        }
    }
}
