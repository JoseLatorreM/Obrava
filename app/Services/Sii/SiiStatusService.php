<?php

namespace App\Services\Sii;

use App\Models\InvoiceRef;
use App\Services\AuditLogger;
use DomainException;

/**
 * Consulta el estado de un envío y traduce la respuesta del SII a los estados
 * internos del documento.
 *
 * Un TrackID solo significa "recibido". La aceptación se decide con el
 * resumen por documento (`accepted`/`rejected`/`repairs`), no con el código
 * del sobre.
 */
class SiiStatusService
{
    private const REJECTED_CODES = [
        'RSC', 'RCT', 'RFR', 'RCH', 'RCO', 'FNA', 'RDC', 'RCR', 'VOF',
    ];

    private const ACCEPTED_CODES = ['EPR', 'LOK'];

    private const REPAIR_CODES = ['RPR', 'RLV'];

    public function __construct(
        private readonly SiiDteSender $dteSender,
        private readonly SiiBoletaService $boleta,
        private readonly SiiEmitterService $emitters,
        private readonly AuditLogger $audit,
    ) {}

    public function check(InvoiceRef $invoice, ?int $actorId = null): InvoiceRef
    {
        if (! $invoice->sii_track_id) {
            throw new DomainException('Este documento aún no registra un TrackID del SII para consultar.');
        }

        $emitter = $this->emitters->activeEmitter();
        $certificate = $this->emitters->loadCertificate($emitter);
        $rutEmisor = (string) ($invoice->rut_emisor ?: $emitter->rut_emisor);

        $data = in_array((int) $invoice->dte_type, [39, 41], true)
            ? $this->boleta->check($emitter, $certificate, $rutEmisor, (string) $invoice->sii_track_id)
            : $this->dteSender->check($emitter, $certificate, $rutEmisor, (string) $invoice->sii_track_id);

        [$siiStatus, $glosa] = $this->mapStatus($data);

        $invoice->update([
            'status' => match ($siiStatus) {
                'aceptado_sii' => 'aceptada',
                'rechazado_sii' => 'rechazada',
                default => $invoice->status,
            },
            'sii_status' => $siiStatus,
            'sii_glosa' => mb_substr($glosa, 0, 490),
            'sii_checked_at' => now(),
        ]);

        $this->audit->log(
            eventType: 'sii.dte_status_checked',
            auditable: $invoice,
            after: ['track_id' => $invoice->sii_track_id, 'sii_status' => $siiStatus],
            companyId: $invoice->company_id,
            actorId: $actorId,
        );

        return $invoice->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: string}
     */
    private function mapStatus(array $data): array
    {
        $code = strtoupper((string) ($data['status'] ?? $data['estado'] ?? ''));
        $summary = $this->summary($data);
        $error = (bool) ($data['error'] ?? false);

        if ($code === '') {
            return ['en_revision_sii', $this->glosa($data, $summary, 'El SII no entregó un estado reconocible')];
        }

        if (in_array($code, self::REJECTED_CODES, true) || $summary['rejected'] > 0) {
            return ['rechazado_sii', $this->glosa($data, $summary, 'El SII rechazó el documento')];
        }

        if ($error) {
            return ['rechazado_sii', $this->glosa($data, $summary, 'El SII reportó un error en el envío')];
        }

        if (in_array($code, self::REPAIR_CODES, true) || $summary['repairs'] > 0) {
            return ['aceptado_con_reparos', $this->glosa($data, $summary, 'Documento aceptado con reparos')];
        }

        if (! in_array($code, self::ACCEPTED_CODES, true)) {
            return ['en_revision_sii', $this->glosa($data, $summary, 'Envío en proceso en el SII')];
        }

        if ($summary['reported'] > 0 && $summary['accepted'] === 0) {
            return ['en_revision_sii', $this->glosa($data, $summary, 'Envío recibido, pendiente de aceptación')];
        }

        return ['aceptado_sii', $this->glosa($data, $summary, 'Documento aceptado por el SII')];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{reported: int, accepted: int, rejected: int, repairs: int}
     */
    private function summary(array $data): array
    {
        $resume = $data['resume'] ?? $data['resumen'] ?? [];

        if (! is_array($resume)) {
            $resume = [];
        }

        if (array_is_list($resume)) {
            $resume = array_reduce($resume, static function (array $carry, mixed $row): array {
                if (! is_array($row)) {
                    return $carry;
                }

                foreach (['reported' => 'reported', 'informados' => 'reported', 'accepted' => 'accepted', 'aceptados' => 'accepted', 'rejected' => 'rejected', 'rechazados' => 'rejected', 'repairs' => 'repairs', 'reparos' => 'repairs'] as $key => $target) {
                    $carry[$target] += (int) ($row[$key] ?? 0);
                }

                return $carry;
            }, ['reported' => 0, 'accepted' => 0, 'rejected' => 0, 'repairs' => 0]);
        }

        return [
            'reported' => (int) ($resume['reported'] ?? $resume['informados'] ?? 0),
            'accepted' => (int) ($resume['accepted'] ?? $resume['aceptados'] ?? 0),
            'rejected' => (int) ($resume['rejected'] ?? $resume['rechazados'] ?? 0),
            'repairs' => (int) ($resume['repairs'] ?? $resume['reparos'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{reported: int, accepted: int, rejected: int, repairs: int}  $summary
     */
    private function glosa(array $data, array $summary, string $fallback): string
    {
        $message = (string) ($data['description'] ?? $data['glosa'] ?? $data['mensaje'] ?? $fallback);

        return sprintf(
            '%s · %s (%d informados, %d aceptados, %d rechazados, %d reparos)',
            $message,
            strtoupper((string) ($data['status'] ?? $data['estado'] ?? 'SIN ESTADO')),
            $summary['reported'],
            $summary['accepted'],
            $summary['rejected'],
            $summary['repairs'],
        );
    }
}
