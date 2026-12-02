<?php

namespace App\Services\Sii;

use App\Models\InvoiceRef;
use App\Models\Order;
use App\Models\SiiCaf;
use App\Models\SiiEmitter;
use App\Services\AuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Punto de entrada del módulo DTE.
 *
 * Orquesta emisión, firma, persistencia, envío y consulta; cada paso vive en
 * un servicio especializado.
 */
class SiiDteService
{
    public function __construct(
        private readonly SiiEmitterService $emitters,
        private readonly SiiCafService $cafs,
        private readonly SiiDteBuilder $builder,
        private readonly SiiGuideBuilder $guideBuilder,
        private readonly SiiDteSigner $signer,
        private readonly SiiInvoicePersister $persister,
        private readonly SiiDteSender $dteSender,
        private readonly SiiBoletaService $boleta,
        private readonly SiiStatusService $status,
        private readonly AuditLogger $audit,
    ) {}

    public function activeEmitter(): SiiEmitter
    {
        return $this->emitters->activeEmitter();
    }

    public function uploadCertificate(SiiEmitter $emitter, string $pfxBinary, string $password): SiiEmitter
    {
        return $this->emitters->uploadCertificate($emitter, $pfxBinary, $password);
    }

    public function registerCafXml(string $xmlContent, string $environment = 'certificacion', ?int $uploadedBy = null): SiiCaf
    {
        return $this->cafs->registerCafXml($xmlContent, $environment, $uploadedBy);
    }

    public function issueFromOrder(Order $order, ?int $dteType = null, ?int $actorId = null): InvoiceRef
    {
        $order->loadMissing(['items', 'company']);

        $existing = InvoiceRef::where('order_id', $order->id)
            ->whereIn('dte_type', [33, 34])
            ->whereNotIn('sii_status', ['anulado_nc', 'rechazado_sii', 'error_envio'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $resolvedType = $dteType ?? 33;

        if (! in_array($resolvedType, [33, 34], true)) {
            throw new DomainException('OBRAVA solo emite facturas electrónicas a empresas. La boleta 39 no está habilitada en este canal.');
        }

        if (! $order->company_id || ! $order->company) {
            throw new DomainException('La orden no tiene una empresa compradora asociada. La facturación está disponible solo para empresas.');
        }

        if (! ($order->company->rut_display || $order->customer_rut)) {
            throw new DomainException('Para emitir Factura Electrónica (DTE 33) la empresa debe tener RUT receptor válido.');
        }

        $emitter = $this->emitters->activeEmitter();
        $this->emitters->assertReady($emitter);
        $certificate = $this->emitters->loadCertificate($emitter);

        $invoice = DB::transaction(function () use ($order, $emitter, $certificate, $resolvedType, $actorId): InvoiceRef {
            [$cafRecord, $folio] = $this->cafs->allocateNextFolio($emitter, $resolvedType);

            $payload = $this->builder->forOrder($order, $emitter, $resolvedType, $folio);
            $signed = $this->signer->sign($payload, $emitter, $cafRecord, $certificate);

            return $this->persister->persist(
                signed: $signed,
                payload: $payload,
                emitter: $emitter,
                cafRecord: $cafRecord,
                order: $order,
                actorId: $actorId,
            );
        });

        $order->update(['invoice_status' => 'emitida']);

        if ($emitter->auto_send_to_sii) {
            $invoice = $this->tryAutoSend($invoice, $actorId);
        }

        return $invoice;
    }

    /**
     * Emite una guía de despacho (DTE 52) para la orden.
     *
     * @param  array<string, mixed>  $transport
     */
    public function issueGuide(Order $order, array $transport, ?int $actorId = null): InvoiceRef
    {
        $order->loadMissing(['items', 'company']);

        if (! $order->company_id || ! $order->company) {
            throw new DomainException('La guía de despacho solo está disponible para órdenes de empresas.');
        }

        $existing = InvoiceRef::where('order_id', $order->id)
            ->where('dte_type', 52)
            ->whereNotIn('sii_status', ['anulado_nc', 'rechazado_sii', 'error_envio'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $invoiceExists = InvoiceRef::where('order_id', $order->id)
            ->whereIn('dte_type', [33, 34])
            ->whereNotIn('sii_status', ['anulado_nc', 'rechazado_sii', 'error_envio'])
            ->exists();

        if ($invoiceExists) {
            throw new DomainException('La factura o boleta ya fue emitida. La guía de despacho debe emitirse antes del documento de venta.');
        }

        $guideTransport = SiiGuideTransport::fromArray($transport);

        $emitter = $this->emitters->activeEmitter();
        $this->emitters->assertReady($emitter);
        $certificate = $this->emitters->loadCertificate($emitter);

        $guide = DB::transaction(function () use ($order, $emitter, $certificate, $guideTransport, $actorId): InvoiceRef {
            [$cafRecord, $folio] = $this->cafs->allocateNextFolio($emitter, 52);

            $payload = $this->guideBuilder->forGuide($order, $emitter, $folio, $guideTransport);
            $signed = $this->signer->sign($payload, $emitter, $cafRecord, $certificate);

            return $this->persister->persist(
                signed: $signed,
                payload: $payload,
                emitter: $emitter,
                cafRecord: $cafRecord,
                order: $order,
                actorId: $actorId,
            );
        });

        $order->update([
            'invoice_status' => 'guia_emitida',
            'sii_transport' => $guideTransport->toArray(),
        ]);

        if ($emitter->auto_send_to_sii) {
            $guide = $this->tryAutoSend($guide, $actorId);
        }

        return $guide;
    }

    public function issueCreditNote(
        InvoiceRef $originalInvoice,
        int $codRef = 1,
        string $reason = 'Anula documento de referencia',
        ?int $actorId = null,
    ): InvoiceRef {
        if (! in_array($codRef, [1, 2], true)) {
            throw new DomainException('Código de referencia SII no soportado. Usa 1 (anula) o 2 (corrige texto).');
        }

        $originalInvoice->loadMissing(['order.items', 'company']);
        $order = $originalInvoice->order;

        if (! $order) {
            throw new DomainException('El documento tributario no tiene una orden asociada para construir el detalle.');
        }

        $emitter = $this->emitters->activeEmitter();
        $this->emitters->assertReady($emitter);
        $certificate = $this->emitters->loadCertificate($emitter);

        $creditNote = DB::transaction(function () use ($originalInvoice, $order, $emitter, $certificate, $codRef, $reason, $actorId): InvoiceRef {
            [$cafRecord, $folio] = $this->cafs->allocateNextFolio($emitter, 61);

            $payload = $this->builder->forCreditNote($originalInvoice, $emitter, $folio, $codRef, $reason);
            $signed = $this->signer->sign($payload, $emitter, $cafRecord, $certificate);

            $note = $this->persister->persist(
                signed: $signed,
                payload: $payload,
                emitter: $emitter,
                cafRecord: $cafRecord,
                order: $order,
                actorId: $actorId,
                referenced: $originalInvoice,
                referenceCode: $codRef,
                referenceReason: $reason,
            );

            if ($codRef === 1) {
                $originalInvoice->update([
                    'status' => 'anulada',
                    'sii_status' => 'anulado_nc',
                ]);
                $order->update(['invoice_status' => 'nota_credito']);
            }

            return $note;
        });

        if ($emitter->auto_send_to_sii) {
            $creditNote = $this->tryAutoSend($creditNote, $actorId);
        }

        return $creditNote;
    }

    public function sendToSii(InvoiceRef $invoice, ?int $actorId = null): InvoiceRef
    {
        if (! $invoice->private_envelope_xml_path || ! Storage::disk('local')->exists($invoice->private_envelope_xml_path)) {
            throw new DomainException('El documento no posee sobre firmado para transmitir al SII.');
        }

        $emitter = $this->emitters->activeEmitter();
        $certificate = $this->emitters->loadCertificate($emitter);
        $envelopeXml = (string) Storage::disk('local')->get($invoice->private_envelope_xml_path);
        $rutEmisor = (string) ($invoice->rut_emisor ?: $emitter->rut_emisor);

        $trackId = in_array((int) $invoice->dte_type, [39, 41], true)
            ? $this->boleta->send($emitter, $certificate, $rutEmisor, $envelopeXml)
            : $this->dteSender->send($emitter, $certificate, $rutEmisor, $envelopeXml);

        $invoice->update([
            'status' => 'enviada_sii',
            'sii_track_id' => $trackId,
            'sii_status' => 'enviado_sii',
            'sii_glosa' => "Envío recibido por SII ({$invoice->environment}). TrackID: {$trackId}",
            'sent_to_sii_at' => now(),
        ]);

        $this->audit->log(
            eventType: 'sii.dte_sent',
            auditable: $invoice,
            after: ['dte_type' => $invoice->dte_type, 'folio' => $invoice->folio, 'track_id' => $trackId],
            companyId: $invoice->company_id,
            actorId: $actorId,
        );

        return $invoice->fresh();
    }

    public function checkSiiStatus(InvoiceRef $invoice, ?int $actorId = null): InvoiceRef
    {
        return $this->status->check($invoice, $actorId);
    }

    public function normalizeSiiRut(string $rut): string
    {
        return $this->emitters->normalizeRut($rut);
    }

    private function tryAutoSend(InvoiceRef $invoice, ?int $actorId): InvoiceRef
    {
        try {
            return $this->sendToSii($invoice, $actorId);
        } catch (\Throwable $e) {
            $invoice->update([
                'sii_status' => 'error_envio',
                'sii_glosa' => mb_substr($e->getMessage(), 0, 490),
            ]);

            return $invoice->fresh();
        }
    }
}
