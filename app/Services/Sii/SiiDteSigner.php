<?php

namespace App\Services\Sii;

use App\Models\SiiCaf;
use App\Models\SiiEmitter;
use Derafu\Certificate\Contract\CertificateInterface;
use libredte\lib\Core\Package\Billing\Component\Document\Support\DocumentBag;
use libredte\lib\Core\Package\Billing\Component\TradingParties\Entity\AutorizacionDte;
use libredte\lib\Core\Package\Billing\Component\TradingParties\Entity\Receptor;
use RuntimeException;

/**
 * Timbra, firma y renderiza un DTE y su sobre de envío con LibreDTE.
 */
class SiiDteSigner
{
    private const CEDIBLE_DTE_TYPES = [33, 34, 52];

    public function __construct(
        private readonly SiiBilling $billing,
        private readonly SiiEmitterService $emitters,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     xml: string,
     *     envelope: string,
     *     pdf: string,
     *     cedible_pdf: string|null,
     *     normalized: array<string, mixed>,
     *     dte_type: int,
     *     folio: int
     * }
     */
    public function sign(
        array $payload,
        SiiEmitter $emitter,
        SiiCaf $cafRecord,
        CertificateInterface $certificate,
    ): array {
        $billing = $this->billing->package();
        $documentComponent = $billing->getDocumentComponent();

        $cafEntity = $billing
            ->getIdentifierComponent()
            ->getCafLoaderWorker()
            ->load((string) $cafRecord->xml_encrypted);

        $bag = new DocumentBag(
            inputData: $payload,
            caf: $cafEntity,
            certificate: $certificate,
        );

        $documentComponent->getParserWorker()->parse($bag);
        $documentComponent->getBuilderWorker()->build($bag);

        $validator = $documentComponent->getValidatorWorker();
        $validator->validateSchema($bag);
        $signature = $validator->validateSignature($bag);

        if (! $signature->isValid()) {
            throw new RuntimeException('La firma electrónica del DTE generado no superó la verificación criptográfica.');
        }

        $dteType = (int) $payload['Encabezado']['IdDoc']['TipoDTE'];
        $folio = (int) $payload['Encabezado']['IdDoc']['Folio'];

        // La carátula del sobre que se sube al SII siempre se dirige al SII,
        // no al receptor comercial del documento.
        $bag->setReceptor(new Receptor(
            rut: '60803000-K',
            razon_social: 'Servicio de Impuestos Internos',
            giro: 'Gobierno',
            direccion: 'Alonso Ovalle 680',
            comuna: 'Santiago',
            ciudad: 'Santiago',
        ));

        [$resolutionDate, $resolutionNumber] = $this->emitters->resolucion($emitter);
        $bag->requireEmisor()->setAutorizacionDte(new AutorizacionDte($resolutionDate, $resolutionNumber));

        $dispatcher = $documentComponent->getDispatcherWorker();
        $envelope = $dispatcher->create($bag);
        $dispatcher->validateSchema($envelope);

        foreach ($dispatcher->validateSignature($envelope) as $envelopeSignature) {
            if (! $envelopeSignature->isValid()) {
                throw new RuntimeException('La firma electrónica del sobre EnvioDTE no es válida.');
            }
        }

        $renderings = $this->renderingsFor($dteType);

        $bag->getOptions()->set('renderer.renderings', $renderings);
        $renderResult = $documentComponent->getRendererWorker()->render($bag);

        return [
            'xml' => (string) $bag->requireDocument()->getXml(),
            'envelope' => $envelope->requireXmlDocument()->saveXml(),
            'pdf' => $renderResult->getRendering('tributaria')->getContent(),
            'cedible_pdf' => $renderResult->hasRendering('cedible')
                ? $renderResult->getRendering('cedible')->getContent()
                : null,
            'normalized' => (array) $bag->requireNormalizedData(),
            'dte_type' => $dteType,
            'folio' => $folio,
        ];
    }

    /**
     * Las boletas solo llevan copia tributaria; las facturas y guías también
     * exigen copia cedible para el receptor.
     *
     * @return array<string, int>
     */
    private function renderingsFor(int $dteType): array
    {
        $renderings = ['tributaria' => 1];

        if (in_array($dteType, self::CEDIBLE_DTE_TYPES, true)) {
            $renderings['cedible'] = 1;
        }

        return $renderings;
    }
}
