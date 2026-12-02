<?php

namespace App\Services\Sii;

use App\Models\InvoiceRef;
use App\Models\Order;
use App\Models\SiiCaf;
use App\Models\SiiEmitter;
use App\Services\AuditLogger;
use DomainException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Guarda los archivos privados del DTE y registra el documento emitido.
 */
class SiiInvoicePersister
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $signed
     * @param  array<string, mixed>  $payload
     */
    public function persist(
        array $signed,
        array $payload,
        SiiEmitter $emitter,
        SiiCaf $cafRecord,
        Order $order,
        ?int $actorId = null,
        ?InvoiceRef $referenced = null,
        ?int $referenceCode = null,
        ?string $referenceReason = null,
    ): InvoiceRef {
        if (! $order->company_id) {
            throw new DomainException('No se puede registrar un DTE sin empresa compradora.');
        }

        $basePath = $this->basePath($emitter, $signed['dte_type'], $signed['folio']);
        $paths = [
            'pdf' => "{$basePath}.pdf",
            'xml' => "{$basePath}.xml",
            'envelope' => "{$basePath}_envio.xml",
            'cedible' => $signed['cedible_pdf'] !== null ? "{$basePath}_cedible.pdf" : null,
        ];

        $this->store($paths['pdf'], $signed['pdf']);
        $this->store($paths['xml'], $signed['xml']);
        $this->store($paths['envelope'], $signed['envelope']);

        if ($paths['cedible'] !== null) {
            $this->store($paths['cedible'], $signed['cedible_pdf']);
        }

        $totals = (array) ($signed['normalized']['Encabezado']['Totales'] ?? []);
        $receptor = (array) ($payload['Encabezado']['Receptor'] ?? []);
        $ted = $this->ted($signed['xml']);

        $invoice = InvoiceRef::create([
            'order_id' => $order->id,
            'company_id' => $order->company_id,
            'environment' => $emitter->environment,
            'caf_id' => $cafRecord->id,
            'dte_type' => $signed['dte_type'],
            'folio' => (string) $signed['folio'],
            'rut_emisor' => $emitter->rut_emisor,
            'rut_receptor' => (string) ($receptor['RUTRecep'] ?? ''),
            'razon_social_receptor' => (string) ($receptor['RznSocRecep'] ?? ''),
            'giro_receptor' => isset($receptor['GiroRecep']) ? (string) $receptor['GiroRecep'] : null,
            'direccion_receptor' => isset($receptor['DirRecep']) ? (string) $receptor['DirRecep'] : null,
            'comuna_receptor' => isset($receptor['CmnaRecep']) ? (string) $receptor['CmnaRecep'] : null,
            'net_amount' => (int) ($totals['MntNeto'] ?? $order->subtotal),
            'exempt_amount' => (int) ($totals['MntExe'] ?? 0),
            'tax_amount' => (int) ($totals['IVA'] ?? $order->tax),
            'total_amount' => (int) ($totals['MntTotal'] ?? $order->total),
            'status' => 'emitida',
            'sii_status' => 'firmado_pendiente_envio',
            'sii_glosa' => "DTE {$signed['dte_type']} Folio {$signed['folio']} timbrado y firmado digitalmente ({$emitter->environment}).",
            'issued_date' => now()->toDateString(),
            'issued_by' => $actorId,
            'private_pdf_path' => $paths['pdf'],
            'private_cedible_pdf_path' => $paths['cedible'],
            'private_xml_path' => $paths['xml'],
            'private_envelope_xml_path' => $paths['envelope'],
            'ted_xml' => $ted,
            'referenced_invoice_id' => $referenced?->id,
            'reference_code' => $referenceCode,
            'reference_reason' => $referenceReason !== null ? mb_substr($referenceReason, 0, 180) : null,
        ]);

        $this->audit->log(
            eventType: 'sii.dte_issued',
            auditable: $invoice,
            after: [
                'dte_type' => $signed['dte_type'],
                'folio' => $signed['folio'],
                'total' => $invoice->total_amount,
                'environment' => $emitter->environment,
            ],
            companyId: $order->company_id,
            actorId: $actorId,
        );

        return $invoice;
    }

    private function basePath(SiiEmitter $emitter, int $dteType, int $folio): string
    {
        $suffix = now()->format('YmdHis').'-'.Str::lower(Str::random(6));

        return "sii/dte/{$emitter->environment}/T{$dteType}_F{$folio}_{$suffix}";
    }

    private function store(string $path, string $content): void
    {
        Storage::disk('local')->put($path, $content);
    }

    private function ted(string $xml): ?string
    {
        return preg_match('/<TED\b.*?<\/TED>/s', $xml, $matches) ? $matches[0] : null;
    }
}
