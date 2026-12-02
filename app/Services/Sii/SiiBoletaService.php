<?php

namespace App\Services\Sii;

use App\Models\SiiEmitter;
use Derafu\Certificate\Contract\CertificateInterface;
use DomainException;

/**
 * Envío y consulta de boletas electrónicas por el API REST del SII.
 *
 * La autenticación vive en `SiiBoletaAuthService` y el transporte en
 * `SiiBoletaHttp`; aquí solo se arma el envío y se interpreta la respuesta.
 */
class SiiBoletaService
{
    public function __construct(
        private readonly SiiBoletaHttp $http,
        private readonly SiiBoletaAuthService $auth,
        private readonly SiiEmitterService $emitters,
    ) {}

    public function send(
        SiiEmitter $emitter,
        CertificateInterface $certificate,
        string $rutEmisor,
        string $envelopeXml,
    ): string {
        $rutCompany = $this->emitters->normalizeRut($rutEmisor);
        [$companyNumber, $companyDv] = $this->splitRut($rutCompany);
        [$senderNumber, $senderDv] = $this->splitRut($this->certificateRut($certificate));

        $tmpPath = tempnam(sys_get_temp_dir(), 'sii_boleta_');
        if ($tmpPath === false) {
            throw new DomainException('No fue posible preparar el archivo temporal de la boleta.');
        }

        file_put_contents($tmpPath, $envelopeXml);

        try {
            $response = $this->uploadEnvelope($emitter, $certificate, [
                'rutSender' => $senderNumber,
                'dvSender' => $senderDv,
                'rutCompany' => $companyNumber,
                'dvCompany' => $companyDv,
                'archivo' => new \CURLFile($tmpPath, 'application/xml', 'EnvioBOLETA.xml'),
            ]);

            if ($response[0] === 401) {
                $this->auth->forget($emitter);
                $response = $this->uploadEnvelope($emitter, $certificate, [
                    'rutSender' => $senderNumber,
                    'dvSender' => $senderDv,
                    'rutCompany' => $companyNumber,
                    'dvCompany' => $companyDv,
                    'archivo' => new \CURLFile($tmpPath, 'application/xml', 'EnvioBOLETA.xml'),
                ]);
            }

            [$status, $body] = $response;
        } finally {
            @unlink($tmpPath);
        }

        $data = $this->http->decode($body);

        if ($status >= 400) {
            throw new DomainException('El SII rechazó el envío de la boleta: '.$this->http->errorMessage($data, $body));
        }

        $trackId = (string) ($data['trackid'] ?? $data['trackId'] ?? '');

        if ($trackId === '') {
            throw new DomainException('El SII no devolvió TrackID para la boleta: '.$this->http->errorMessage($data, $body));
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
        $rutCompany = $this->emitters->normalizeRut($rutEmisor);

        $response = $this->statusRequest($emitter, $certificate, $rutCompany, $trackId);

        if ($response[0] === 401) {
            $this->auth->forget($emitter);
            $response = $this->statusRequest($emitter, $certificate, $rutCompany, $trackId);
        }

        [$status, $body] = $response;
        $data = $this->http->decode($body);

        if ($status >= 400) {
            throw new DomainException('No fue posible consultar el estado de la boleta: '.$this->http->errorMessage($data, $body));
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array{0: int, 1: string}
     */
    private function uploadEnvelope(
        SiiEmitter $emitter,
        CertificateInterface $certificate,
        array $fields,
    ): array {
        return $this->http->request(
            url: $this->http->uploadBase($emitter).'/boleta.electronica.envio',
            method: 'POST',
            headers: [
                'User-Agent: '.SiiBoletaHttp::USER_AGENT,
                'Accept: application/json',
                'Cookie: TOKEN='.$this->auth->token($emitter, $certificate),
            ],
            fields: $fields,
        );
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function statusRequest(
        SiiEmitter $emitter,
        CertificateInterface $certificate,
        string $rutCompany,
        string $trackId,
    ): array {
        return $this->http->request(
            url: $this->http->authBase($emitter).'/boleta.electronica.envio/'.$rutCompany.'-'.$trackId,
            method: 'GET',
            headers: [
                'User-Agent: '.SiiBoletaHttp::USER_AGENT,
                'Accept: application/json',
                'Cookie: TOKEN='.$this->auth->token($emitter, $certificate),
            ],
        );
    }

    private function certificateRut(CertificateInterface $certificate): string
    {
        try {
            return $this->emitters->normalizeRut($certificate->getId());
        } catch (\Throwable) {
            throw new DomainException('No fue posible obtener el RUT del titular del certificado digital.');
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitRut(string $rut): array
    {
        $parts = explode('-', $this->emitters->normalizeRut($rut));

        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            throw new DomainException("El RUT [{$rut}] no es válido para enviar boletas al SII.");
        }

        return [$parts[0], $parts[1]];
    }
}
