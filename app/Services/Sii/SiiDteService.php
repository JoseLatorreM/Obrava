<?php

namespace App\Services\Sii;

use App\Enums\CustomerType;
use App\Models\InvoiceRef;
use App\Models\Order;
use App\Models\SiiCaf;
use App\Models\SiiEmitter;
use App\Services\AuditLogger;
use Derafu\Certificate\Contract\CertificateInterface;
use Derafu\Certificate\Service\CertificateLoader;
use Derafu\Kernel\Environment;
use Derafu\Xml\XmlDocument;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use libredte\lib\Core\Application;
use libredte\lib\Core\Package\Billing\BillingPackage;
use libredte\lib\Core\Package\Billing\Component\Document\Support\DocumentBag;
use libredte\lib\Core\Package\Billing\Component\Integration\Enum\SiiEnvironment;
use libredte\lib\Core\Package\Billing\Component\Integration\Support\SiiRequest;
use libredte\lib\Core\Package\Billing\Component\TradingParties\Entity\AutorizacionDte;
use RuntimeException;

class SiiDteService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function activeEmitter(): SiiEmitter
    {
        $emitter = SiiEmitter::where('is_active', true)->latest('id')->first();
        if ($emitter) {
            return $emitter;
        }

        return SiiEmitter::create([
            'environment' => (string) config('sii.environment', 'certificacion'),
            'rut_emisor' => (string) (config('sii.emitter.rut') ?: '76123456-0'),
            'razon_social' => (string) config('sii.emitter.razon_social', 'OBRAVA SPA'),
            'giro' => mb_substr((string) config('sii.emitter.giro', 'COMERCIALIZACION DE INSUMOS INDUSTRIALES'), 0, 80),
            'acteco' => (int) config('sii.emitter.acteco', 466302),
            'direccion_origen' => mb_substr((string) config('sii.emitter.direccion', 'Santiago'), 0, 70),
            'comuna_origen' => mb_substr((string) config('sii.emitter.comuna', 'Santiago'), 0, 40),
            'ciudad_origen' => mb_substr((string) config('sii.emitter.ciudad', 'Santiago'), 0, 40),
            'resolucion_fecha' => (string) config('sii.emitter.resolucion_fecha', '2026-01-01'),
            'resolucion_numero' => (int) config('sii.emitter.resolucion_numero', 0),
            'auto_issue_on_payment' => (bool) config('sii.auto_issue_on_payment', false),
            'auto_send_to_sii' => (bool) config('sii.auto_send_to_sii', false),
            'is_active' => true,
        ]);
    }

    /**
     * Validates a PKCS#12 (.pfx / .p12) digital signature file, extracts holder metadata,
     * and stores it encrypted/privately outside public/.
     */
    public function uploadCertificate(SiiEmitter $emitter, string $pfxBinary, string $password): SiiEmitter
    {
        $loader = new CertificateLoader;
        $cert = $loader->loadFromData($pfxBinary, $password);

        if (! $cert->isActive()) {
            throw new DomainException('El certificado digital ingresado está vencido o aún no entra en vigencia.');
        }

        $privatePath = 'sii/certs/firma_emisor_'.$emitter->id.'_'.time().'.pfx';
        Storage::disk('local')->put($privatePath, $pfxBinary);

        if ($emitter->cert_private_path && Storage::disk('local')->exists($emitter->cert_private_path)) {
            Storage::disk('local')->delete($emitter->cert_private_path);
        }

        $holderRut = null;
        try {
            $holderRut = $cert->getId();
        } catch (\Throwable) {
        }

        $holderName = $cert->getNames()[0] ?? null;
        $expiresAt = Carbon::parse($cert->getTo())->toDateString();

        $emitter->update([
            'cert_private_path' => $privatePath,
            'cert_password_encrypted' => $password,
            'cert_rut_titular' => $holderRut,
            'cert_subject_name' => $holderName ? mb_substr((string) $holderName, 0, 160) : null,
            'cert_expires_at' => $expiresAt,
        ]);

        $this->audit->log(
            eventType: 'sii.certificate_uploaded',
            auditable: $emitter,
            after: [
                'cert_rut_titular' => $emitter->cert_rut_titular,
                'cert_expires_at' => $emitter->cert_expires_at?->toDateString(),
            ],
            actorId: auth()->id(),
        );

        return $emitter->fresh();
    }

    /**
     * Parses and stores an official SII CAF (.xml) file for folio allocation.
     */
    public function registerCafXml(string $xmlContent, string $environment = 'certificacion', ?int $uploadedBy = null): SiiCaf
    {
        $cafEntity = $this->billing()
            ->getIdentifierComponent()
            ->getCafLoaderWorker()
            ->load($xmlContent);

        $cafData = $cafEntity->toArray();
        $rutEmisor = $this->normalizeSiiRut((string) ($cafData['emisor']['rut'] ?? ''));
        $dteType = (int) ($cafData['tipo_documento'] ?? 0);
        $desde = (int) ($cafData['folio_desde'] ?? 0);
        $hasta = (int) ($cafData['folio_hasta'] ?? 0);

        if ($dteType <= 0 || $desde <= 0 || $hasta < $desde) {
            throw new DomainException('El archivo CAF XML no contiene un rango válido de folios SII.');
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
                'expires_date' => ! empty($cafData['fecha_vencimiento']) ? (string) $cafData['fecha_vencimiento'] : null,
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
     * Issues, stamps (TED), XSD-validates, signs (XML-DSig), and renders PDF for an Order:
     * - DTE 33 (Factura Electrónica) for companies with RUT
     * - DTE 39 (Boleta Electrónica) for individuals
     */
    public function issueFromOrder(Order $order, ?int $dteType = null, ?int $actorId = null): InvoiceRef
    {
        $order->loadMissing(['items', 'company']);

        $existing = InvoiceRef::where('order_id', $order->id)
            ->whereIn('dte_type', [33, 34, 39])
            ->where('sii_status', '!=', 'anulado_nc')
            ->first();

        if ($existing) {
            return $existing;
        }

        $resolvedType = $dteType ?? (($order->company_id || $order->customer_type === CustomerType::Empresa || $order->customer_rut) ? 33 : 39);

        if ($resolvedType === 33 && ! ($order->company?->rut_display || $order->customer_rut)) {
            throw new DomainException('Para emitir Factura Electrónica (DTE 33) el pedido debe tener RUT receptor válido.');
        }

        $emitter = $this->activeEmitter();
        $certificate = $this->loadEmitterCertificate($emitter);

        $invoice = DB::transaction(function () use ($order, $emitter, $certificate, $resolvedType, $actorId): InvoiceRef {
            [$cafRecord, $folio] = $this->allocateNextFolio($emitter, $resolvedType);

            $dtePayload = $this->buildOrderDtePayload($order, $emitter, $resolvedType, $folio);

            return $this->stampSignAndPersist(
                dtePayload: $dtePayload,
                emitter: $emitter,
                cafRecord: $cafRecord,
                certificate: $certificate,
                order: $order,
                actorId: $actorId,
            );
        });

        $order->update(['invoice_status' => 'emitida']);

        if ($emitter->auto_send_to_sii && $resolvedType !== 39) {
            try {
                $invoice = $this->sendToSii($invoice, $actorId);
            } catch (\Throwable $e) {
                $invoice->update([
                    'sii_status' => 'error_envio',
                    'sii_glosa' => mb_substr($e->getMessage(), 0, 490),
                ]);
            }
        }

        return $invoice;
    }

    /**
     * Issues a legal Electronic Credit Note (DTE 61) referencing an existing Invoice (DTE 33/34/39).
     * CodRef: 1 = Anula documento de referencia, 2 = Corrige texto, 3 = Corrige montos.
     */
    public function issueCreditNote(
        InvoiceRef $originalInvoice,
        int $codRef = 1,
        string $reason = 'Anula documento de referencia',
        ?int $actorId = null,
    ): InvoiceRef {
        $originalInvoice->loadMissing(['order.items', 'company']);
        $order = $originalInvoice->order;

        if (! $order) {
            throw new DomainException('El documento tributario no tiene una orden asociada para construir el detalle.');
        }

        $emitter = $this->activeEmitter();
        $certificate = $this->loadEmitterCertificate($emitter);

        $creditNote = DB::transaction(function () use ($originalInvoice, $order, $emitter, $certificate, $codRef, $reason, $actorId): InvoiceRef {
            [$cafRecord, $folio] = $this->allocateNextFolio($emitter, 61);

            $dtePayload = $this->buildOrderDtePayload($order, $emitter, 61, $folio);
            $dtePayload['Referencia'] = [[
                'NroLinRef' => 1,
                'TpoDocRef' => (int) $originalInvoice->dte_type,
                'FolioRef' => (int) $originalInvoice->folio,
                'FchRef' => ($originalInvoice->issued_date ?? now())->format('Y-m-d'),
                'CodRef' => $codRef,
                'RazonRef' => mb_substr($reason, 0, 90),
            ]];

            $nc = $this->stampSignAndPersist(
                dtePayload: $dtePayload,
                emitter: $emitter,
                cafRecord: $cafRecord,
                certificate: $certificate,
                order: $order,
                actorId: $actorId,
                referencedInvoice: $originalInvoice,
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

            return $nc;
        });

        if ($emitter->auto_send_to_sii) {
            try {
                $creditNote = $this->sendToSii($creditNote, $actorId);
            } catch (\Throwable $e) {
                $creditNote->update([
                    'sii_status' => 'error_envio',
                    'sii_glosa' => mb_substr($e->getMessage(), 0, 490),
                ]);
            }
        }

        return $creditNote;
    }

    /**
     * Transmits the signed EnvioDTE XML envelope to the SII (Maullín for certificacion, Palena for produccion)
     * and stores the official TrackID.
     */
    public function sendToSii(InvoiceRef $invoice, ?int $actorId = null): InvoiceRef
    {
        if (! $invoice->private_envelope_xml_path || ! Storage::disk('local')->exists($invoice->private_envelope_xml_path)) {
            throw new DomainException('El documento no posee sobre EnvioDTE firmado para transmitir al SII.');
        }

        if ((int) $invoice->dte_type === 39) {
            throw new DomainException('Las Boletas Electrónicas (39) utilizan el canal API REST de boletas del SII.');
        }

        $emitter = $this->activeEmitter();
        $certificate = $this->loadEmitterCertificate($emitter);
        $siiRequest = $this->buildSiiRequest($emitter, $certificate);

        $envelopeXml = Storage::disk('local')->get($invoice->private_envelope_xml_path);
        $xmlDoc = new XmlDocument;
        $xmlDoc->loadXml((string) $envelopeXml);

        $rutEmisor = $this->normalizeSiiRut($invoice->rut_emisor ?: $emitter->rut_emisor);

        $response = $this->billing()
            ->getIntegrationComponent()
            ->getSiiDteWorker()
            ->sendXmlDocument(
                request: $siiRequest,
                doc: $xmlDoc,
                company: $rutEmisor,
            );

        $respData = method_exists($response, 'toArray') ? $response->toArray() : [];
        $trackId = (string) ($respData['track_id'] ?? (method_exists($response, 'getTrackId') ? $response->getTrackId() : ''));

        $invoice->update([
            'status' => 'enviada_sii',
            'sii_track_id' => $trackId ?: null,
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

    /**
     * Queries the SII WebService for the acceptance/rejection status of a previously sent TrackID.
     */
    public function checkSiiStatus(InvoiceRef $invoice, ?int $actorId = null): InvoiceRef
    {
        if (! $invoice->sii_track_id) {
            throw new DomainException('Este documento aún no registra un TrackID del SII para consultar.');
        }

        $emitter = $this->activeEmitter();
        $certificate = $this->loadEmitterCertificate($emitter);
        $siiRequest = $this->buildSiiRequest($emitter, $certificate);
        $rutEmisor = $this->normalizeSiiRut($invoice->rut_emisor ?: $emitter->rut_emisor);

        $response = $this->billing()
            ->getIntegrationComponent()
            ->getSiiDteWorker()
            ->checkXmlDocumentSentStatus(
                request: $siiRequest,
                trackId: (int) $invoice->sii_track_id,
                company: $rutEmisor,
            );

        $data = method_exists($response, 'toArray') ? $response->toArray() : [];
        $estado = strtoupper((string) ($data['estado'] ?? $data['status'] ?? 'EN_PROCESO'));
        $glosa = (string) ($data['glosa'] ?? json_encode($data, JSON_UNESCAPED_UNICODE));

        $mappedStatus = match (true) {
            in_array($estado, ['EPR', 'DOK', 'ACEPTADO'], true) => 'aceptado_sii',
            in_array($estado, ['RLV', 'REPARO'], true) => 'aceptado_con_reparos',
            in_array($estado, ['RCH', 'DNK', 'RECHAZADO', 'RSC'], true) => 'rechazado_sii',
            default => 'en_revision_sii',
        };

        $invoice->update([
            'status' => $mappedStatus === 'aceptado_sii' ? 'aceptada' : $invoice->status,
            'sii_status' => $mappedStatus,
            'sii_glosa' => mb_substr($glosa, 0, 490),
            'sii_checked_at' => now(),
        ]);

        $this->audit->log(
            eventType: 'sii.dte_status_checked',
            auditable: $invoice,
            after: ['track_id' => $invoice->sii_track_id, 'sii_status' => $mappedStatus],
            companyId: $invoice->company_id,
            actorId: $actorId,
        );

        return $invoice->fresh();
    }

    /**
     * @param  array<string, mixed>  $dtePayload
     */
    private function stampSignAndPersist(
        array $dtePayload,
        SiiEmitter $emitter,
        SiiCaf $cafRecord,
        CertificateInterface $certificate,
        Order $order,
        ?int $actorId = null,
        ?InvoiceRef $referencedInvoice = null,
        ?int $referenceCode = null,
        ?string $referenceReason = null,
    ): InvoiceRef {
        $billing = $this->billing();
        $documentComp = $billing->getDocumentComponent();

        $cafEntity = $billing
            ->getIdentifierComponent()
            ->getCafLoaderWorker()
            ->load((string) $cafRecord->xml_encrypted);

        $bag = new DocumentBag(
            inputData: $dtePayload,
            caf: $cafEntity,
            certificate: $certificate,
        );

        $documentComp->getParserWorker()->parse($bag);
        $documentComp->getBuilderWorker()->build($bag);

        // Official SII XSD Schema & XML-DSig Cryptographic Verification
        $validator = $documentComp->getValidatorWorker();
        $validator->validateSchema($bag);
        $sigResult = $validator->validateSignature($bag);
        if (! $sigResult->isValid()) {
            throw new RuntimeException('La firma electrónica del DTE generado no superó la verificación criptográfica.');
        }

        // Attach SII Resolution to Emisor and build signed EnvioDTE / EnvioBOLETA envelope
        $emisorEntity = $bag->requireEmisor();
        $emisorEntity->setAutorizacionDte(new AutorizacionDte(
            $emitter->resolucion_fecha->format('Y-m-d'),
            $emitter->environment === 'produccion' ? max(1, $emitter->resolucion_numero) : $emitter->resolucion_numero,
        ));

        $dispatcher = $documentComp->getDispatcherWorker();
        $envelope = $dispatcher->create($bag);
        $dispatcher->validateSchema($envelope);
        foreach ($dispatcher->validateSignature($envelope) as $envSig) {
            if (! $envSig->isValid()) {
                throw new RuntimeException('La firma electrónica del sobre EnvioDTE no es válida.');
            }
        }

        // Render official SII PDF (Tributaria + Cedible if applicable, with PDF417 Timbre Electrónico)
        $bag->getOptions()->set('renderer.renderings', [
            'tributaria' => 1,
        ]);
        $renderResult = $documentComp->getRendererWorker()->render($bag);
        $pdfContent = $renderResult->getRendering('tributaria')->getContent();

        $dteXmlContent = $bag->requireDocument()->getXml();
        $envelopeXmlContent = $envelope->requireXmlDocument()->saveXml();

        $dteType = (int) $dtePayload['Encabezado']['IdDoc']['TipoDTE'];
        $folio = (int) $dtePayload['Encabezado']['IdDoc']['Folio'];
        $rutEmisor = $this->normalizeSiiRut($emitter->rut_emisor);
        $baseDir = "sii/dte/{$emitter->environment}/T{$dteType}_F{$folio}_".time();

        $pdfPath = "{$baseDir}.pdf";
        $xmlPath = "{$baseDir}.xml";
        $envelopePath = "{$baseDir}_envio.xml";

        Storage::disk('local')->put($pdfPath, $pdfContent);
        Storage::disk('local')->put($xmlPath, $dteXmlContent);
        Storage::disk('local')->put($envelopePath, $envelopeXmlContent);

        $normalized = $bag->requireNormalizedData();
        $totales = is_array($normalized['Encabezado']['Totales'] ?? null) ? $normalized['Encabezado']['Totales'] : [];
        $mntNeto = (int) ($totales['MntNeto'] ?? $order->subtotal);
        $mntExe = (int) ($totales['MntExe'] ?? 0);
        $iva = (int) ($totales['IVA'] ?? $order->tax);
        $mntTotal = (int) ($totales['MntTotal'] ?? $order->total);

        $tedXml = preg_match('/<TED\b.*?<\/TED>/s', $dteXmlContent, $tedMatches)
            ? $tedMatches[0]
            : null;
        $receptor = $dtePayload['Encabezado']['Receptor'];

        $invoice = InvoiceRef::create([
            'order_id' => $order->id,
            'company_id' => $order->company_id,
            'environment' => $emitter->environment,
            'caf_id' => $cafRecord->id,
            'dte_type' => $dteType,
            'folio' => (string) $folio,
            'rut_emisor' => $rutEmisor,
            'rut_receptor' => (string) ($receptor['RUTRecep'] ?? ''),
            'razon_social_receptor' => (string) ($receptor['RznSocRecep'] ?? ''),
            'giro_receptor' => isset($receptor['GiroRecep']) ? (string) $receptor['GiroRecep'] : null,
            'direccion_receptor' => isset($receptor['DirRecep']) ? (string) $receptor['DirRecep'] : null,
            'comuna_receptor' => isset($receptor['CmnaRecep']) ? (string) $receptor['CmnaRecep'] : null,
            'net_amount' => $mntNeto,
            'exempt_amount' => $mntExe,
            'tax_amount' => $iva,
            'total_amount' => $mntTotal,
            'status' => 'emitida',
            'sii_status' => 'firmado_pendiente_envio',
            'sii_glosa' => "DTE {$dteType} Folio {$folio} timbrado y firmado digitalmente ({$emitter->environment}).",
            'issued_date' => now()->toDateString(),
            'issued_by' => $actorId,
            'private_pdf_path' => $pdfPath,
            'private_xml_path' => $xmlPath,
            'private_envelope_xml_path' => $envelopePath,
            'ted_xml' => $tedXml,
            'referenced_invoice_id' => $referencedInvoice?->id,
            'reference_code' => $referenceCode,
            'reference_reason' => $referenceReason,
        ]);

        $this->audit->log(
            eventType: 'sii.dte_issued',
            auditable: $invoice,
            after: [
                'dte_type' => $dteType,
                'folio' => $folio,
                'total' => $mntTotal,
                'environment' => $emitter->environment,
            ],
            companyId: $order->company_id,
            actorId: $actorId,
        );

        return $invoice;
    }

    /**
     * Atomically locks and increments the next available folio from an active CAF.
     *
     * @return array{0: SiiCaf, 1: int}
     */
    private function allocateNextFolio(SiiEmitter $emitter, int $dteType): array
    {
        $rutEmisor = $this->normalizeSiiRut($emitter->rut_emisor);

        $caf = SiiCaf::query()
            ->where('environment', $emitter->environment)
            ->where('dte_type', $dteType)
            ->where('rut_emisor', $rutEmisor)
            ->where('is_active', true)
            ->whereColumn('next_folio', '<=', 'folio_hasta')
            ->orderBy('folio_desde')
            ->lockForUpdate()
            ->first();

        if (! $caf || ! $caf->isUsable()) {
            throw new DomainException("No hay folios CAF vigentes disponibles para DTE {$dteType} en ambiente [{$emitter->environment}] (RUT {$rutEmisor}). Carga un archivo CAF XML en Administración → Folios CAF SII.");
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
     * Builds the SII-compliant Encabezado + Detalle (+ OC 801 Referencia) array from an Order.
     *
     * @return array<string, mixed>
     */
    private function buildOrderDtePayload(Order $order, SiiEmitter $emitter, int $dteType, int $folio): array
    {
        $company = $order->company;
        $isBoleta = in_array($dteType, [39, 41], true);

        $rutEmisor = $this->normalizeSiiRut($emitter->rut_emisor);
        $rawRutReceptor = $company?->rut_display ?: ($order->customer_rut ?: ($isBoleta ? '66666666-6' : ''));
        $rutReceptor = $this->normalizeSiiRut($rawRutReceptor);

        $shippingAddr = is_array($order->shipping_address) ? $order->shipping_address : [];
        $dirRecep = $company?->billing_address
            ?: trim(($shippingAddr['street'] ?? ($shippingAddr['address'] ?? 'Santiago')).' '.($shippingAddr['number'] ?? ''));
        $cmnaRecep = $company?->commune ?: ($shippingAddr['commune'] ?? 'Santiago');

        $emisorBlock = [
            'RUTEmisor' => $rutEmisor,
            'RznSoc' => mb_substr($emitter->razon_social, 0, 100),
            'GiroEmis' => mb_substr($emitter->giro, 0, 80),
            'Acteco' => $emitter->acteco,
            'DirOrigen' => mb_substr($emitter->direccion_origen, 0, 70),
            'CmnaOrigen' => mb_substr($emitter->comuna_origen, 0, 20),
            'CiudadOrigen' => mb_substr($emitter->ciudad_origen ?: $emitter->comuna_origen, 0, 20),
        ];

        if ($isBoleta) {
            $emisorBlock = [
                'RUTEmisor' => $rutEmisor,
                'RznSocEmisor' => mb_substr($emitter->razon_social, 0, 100),
                'GiroEmisor' => mb_substr($emitter->giro, 0, 80),
                'DirOrigen' => mb_substr($emitter->direccion_origen, 0, 70),
                'CmnaOrigen' => mb_substr($emitter->comuna_origen, 0, 20),
                'CiudadOrigen' => mb_substr($emitter->ciudad_origen ?: $emitter->comuna_origen, 0, 20),
            ];
        }

        $receptorBlock = [
            'RUTRecep' => $rutReceptor,
            'RznSocRecep' => mb_substr($company?->business_name ?: ($order->business_name ?: $order->customer_name), 0, 100),
        ];

        if (! $isBoleta) {
            $receptorBlock['GiroRecep'] = mb_substr($company?->business_activity ?: ($order->business_activity ?: 'ACTIVIDADES EMPRESARIALES'), 0, 40);
            $receptorBlock['DirRecep'] = mb_substr($dirRecep ?: 'Santiago', 0, 70);
            $receptorBlock['CmnaRecep'] = mb_substr($cmnaRecep ?: 'Santiago', 0, 20);
        }

        // Distinguish whether Order->items store net prices (B2B Quote flow) or gross prices (public Cart flow):
        $itemsSum = (int) $order->items->sum('line_total');
        $itemsAreNet = abs(($itemsSum + $order->shipping_cost) - $order->subtotal) <= 5;

        $detalle = [];
        $lineNum = 1;
        foreach ($order->items as $item) {
            $qty = max(1, (int) $item->quantity);
            if ($isBoleta) {
                $unitGross = $itemsAreNet ? (int) round($item->unit_price * 1.19) : (int) $item->unit_price;
                $unitPriceForDte = $unitGross;
            } else {
                $unitNet = $itemsAreNet ? (int) $item->unit_price : (int) round($item->unit_price / 1.19);
                $unitPriceForDte = $unitNet;
            }

            $detalle[] = [
                'NroLinDet' => $lineNum++,
                'NmbItem' => mb_substr((string) $item->name, 0, 80),
                'QtyItem' => $qty,
                'PrcItem' => max(1, $unitPriceForDte),
            ];
        }

        if ($order->shipping_cost > 0) {
            $shipPrice = $isBoleta
                ? ($itemsAreNet ? (int) round($order->shipping_cost * 1.19) : $order->shipping_cost)
                : $order->shipping_cost;

            $detalle[] = [
                'NroLinDet' => $lineNum++,
                'NmbItem' => 'Despacho y coordinacion logistica',
                'QtyItem' => 1,
                'PrcItem' => $shipPrice,
            ];
        }

        if ($detalle === []) {
            $fallbackPrice = $isBoleta ? max(1, $order->total) : max(1, $order->subtotal);
            $detalle[] = [
                'NroLinDet' => 1,
                'NmbItem' => "Pedido {$order->number}",
                'QtyItem' => 1,
                'PrcItem' => $fallbackPrice,
            ];
        }

        $idDoc = [
            'TipoDTE' => $dteType,
            'Folio' => $folio,
            'FchEmis' => now()->format('Y-m-d'),
        ];

        if ($isBoleta) {
            $idDoc['IndServicio'] = 3;
        } else {
            $idDoc['FmaPago'] = $order->payment_status === 'credito_aprobado' ? 2 : 1;
        }

        $payload = [
            'Encabezado' => [
                'IdDoc' => $idDoc,
                'Emisor' => $emisorBlock,
                'Receptor' => $receptorBlock,
            ],
            'Detalle' => $detalle,
        ];

        // Mandatory Chilean B2B Reference 801 when client Purchase Order (OC) is present
        if (! $isBoleta && $dteType === 33 && ! empty($order->client_po_number)) {
            $payload['Referencia'] = [[
                'NroLinRef' => 1,
                'TpoDocRef' => '801',
                'FolioRef' => mb_substr((string) $order->client_po_number, 0, 18),
                'FchRef' => $order->created_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'RazonRef' => 'Orden de Compra Cliente',
            ]];
        }

        return $payload;
    }

    private function loadEmitterCertificate(SiiEmitter $emitter): CertificateInterface
    {
        if (! $emitter->cert_private_path || ! $emitter->cert_password_encrypted) {
            throw new DomainException('No se ha cargado el Certificado Digital (.pfx) del representante legal en Configuración SII.');
        }

        if (! Storage::disk('local')->exists($emitter->cert_private_path)) {
            throw new DomainException('No se encontró el archivo privado del Certificado Digital (.pfx) en el servidor.');
        }

        $pfxData = (string) Storage::disk('local')->get($emitter->cert_private_path);
        $cert = (new CertificateLoader)->loadFromData($pfxData, (string) $emitter->cert_password_encrypted);

        if (! $cert->isActive()) {
            throw new DomainException('El Certificado Digital (.pfx) se encuentra expirado.');
        }

        return $cert;
    }

    private function buildSiiRequest(SiiEmitter $emitter, CertificateInterface $certificate): SiiRequest
    {
        $env = $emitter->environment === 'produccion'
            ? SiiEnvironment::PRODUCTION
            : SiiEnvironment::STAGING;

        return new SiiRequest($certificate, [
            'environment' => $env,
            'retries' => 3,
        ]);
    }

    private function billing(): BillingPackage
    {
        $libDir = realpath(Application::LIBRARY_DIR) ?: Application::LIBRARY_DIR;
        $env = new Environment(
            name: app()->isProduction() ? 'prod' : 'dev',
            debug: (bool) config('app.debug', false),
            directories: [
                'project' => $libDir,
                'cache' => storage_path('framework/cache/libredte'),
                'config' => $libDir.'/config',
                'log' => storage_path('logs'),
                'resources' => $libDir.'/resources',
            ],
        );

        /** @var BillingPackage $billing */
        $billing = Application::getInstance($env, (bool) config('app.debug', false))
            ->getPackageRegistry()
            ->getBillingPackage();

        return $billing;
    }

    public function normalizeSiiRut(string $rut): string
    {
        $clean = strtoupper(preg_replace('/[^0-9K]/i', '', $rut) ?: '');
        if (strlen($clean) < 2) {
            return $rut;
        }

        return substr($clean, 0, -1).'-'.substr($clean, -1);
    }
}
