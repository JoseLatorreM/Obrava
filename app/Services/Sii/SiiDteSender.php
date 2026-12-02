<?php

namespace App\Services\Sii;

use App\Models\SiiEmitter;
use Derafu\Certificate\Contract\CertificateInterface;
use Derafu\Xml\XmlDocument;
use DomainException;
use libredte\lib\Core\Package\Billing\Component\Integration\Support\SiiRequest;

/**
 * Canal SOAP del SII para facturas, notas de crédito y demás DTE distintos de
 * boletas.
 */
class SiiDteSender
{
    public function __construct(
        private readonly SiiBilling $billing,
        private readonly SiiEmitterService $emitters,
    ) {}

    public function send(
        SiiEmitter $emitter,
        CertificateInterface $certificate,
        string $rutEmisor,
        string $envelopeXml,
    ): string {
        $xmlDocument = new XmlDocument;
        $xmlDocument->loadXml($envelopeXml);

        $response = $this->billing->package()
            ->getIntegrationComponent()
            ->getSiiDteWorker()
            ->sendXmlDocument(
                request: $this->request($emitter, $certificate),
                doc: $xmlDocument,
                company: $this->emitters->normalizeRut($rutEmisor),
            );

        $data = $response->toArray();
        $trackId = (string) ($data['track_id'] ?? $response->getTrackId());

        if ($trackId === '') {
            throw new DomainException('El SII no devolvió un TrackID para el envío.');
        }

        return $trackId;
    }

    /**
     * @return array<string, mixed>
     */
    public function check(
        SiiEmitter $emitter,
        CertificateInterface $certificate,
        string $rutEmisor,
        string $trackId,
    ): array {
        $response = $this->billing->package()
            ->getIntegrationComponent()
            ->getSiiDteWorker()
            ->checkXmlDocumentSentStatus(
                request: $this->request($emitter, $certificate),
                trackId: (int) $trackId,
                company: $this->emitters->normalizeRut($rutEmisor),
            );

        return $response->toArray();
    }

    private function request(SiiEmitter $emitter, CertificateInterface $certificate): SiiRequest
    {
        return new SiiRequest($certificate, [
            'environment' => $this->emitters->environment($emitter),
            'retries' => 3,
        ]);
    }
}
