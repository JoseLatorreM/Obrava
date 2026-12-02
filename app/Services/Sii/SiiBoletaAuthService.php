<?php

namespace App\Services\Sii;

use App\Models\SiiEmitter;
use Derafu\Certificate\Contract\CertificateInterface;
use DomainException;
use Illuminate\Support\Facades\Cache;

/**
 * Autenticación del API de boletas: semilla, firma XML-DSig y token.
 */
class SiiBoletaAuthService
{
    private const TOKEN_TTL_MINUTES = 15;

    public function __construct(
        private readonly SiiBoletaHttp $http,
    ) {}

    public function token(SiiEmitter $emitter, CertificateInterface $certificate): string
    {
        return (string) Cache::remember(
            $this->tokenKey($emitter),
            now()->addMinutes(self::TOKEN_TTL_MINUTES),
            fn (): string => $this->fetchToken($emitter, $certificate),
        );
    }

    public function forget(SiiEmitter $emitter): void
    {
        Cache::forget($this->tokenKey($emitter));
    }

    private function tokenKey(SiiEmitter $emitter): string
    {
        return 'sii:boleta:token:'.$emitter->id.':'.$emitter->environment;
    }

    private function fetchToken(SiiEmitter $emitter, CertificateInterface $certificate): string
    {
        $seed = $this->seed($emitter);
        $signedRequest = $this->signTokenRequest($seed, $certificate);

        [$status, $body] = $this->http->request(
            url: $this->http->authBase($emitter).'/boleta.electronica.token',
            method: 'POST',
            headers: [
                'User-Agent: '.SiiBoletaHttp::USER_AGENT,
                'Accept: application/xml',
                'Content-Type: application/xml',
            ],
            rawBody: $signedRequest,
        );

        $token = $this->http->xmlValue($body, 'TOKEN');

        if ($status >= 400 || $token === '') {
            throw new DomainException('No fue posible autenticarse en el API de boletas del SII.');
        }

        return $token;
    }

    private function seed(SiiEmitter $emitter): string
    {
        [$status, $body] = $this->http->request(
            url: $this->http->authBase($emitter).'/boleta.electronica.semilla',
            method: 'GET',
            headers: [
                'User-Agent: '.SiiBoletaHttp::USER_AGENT,
                'Accept: application/xml',
                'Content-Type: application/xml',
            ],
        );

        $seed = $this->http->xmlValue($body, 'SEMILLA');
        $state = $this->http->xmlValue($body, 'ESTADO');

        if ($status >= 400 || $seed === '' || ($state !== '' && $state !== '00')) {
            throw new DomainException('El SII no entregó la semilla para autenticar las boletas.');
        }

        return $seed;
    }

    /**
     * Firma el XML `<getToken>` con XML-DSig enveloped y RSA-SHA1, que es el
     * formato que exige el API de boletas.
     */
    private function signTokenRequest(string $seed, CertificateInterface $certificate): string
    {
        $document = new \DOMDocument('1.0', 'ISO-8859-1');
        $getToken = $document->createElement('getToken');
        $item = $document->createElement('item');
        $semilla = $document->createElement('Semilla');
        $semilla->appendChild($document->createTextNode($seed));

        $item->appendChild($semilla);
        $getToken->appendChild($item);
        $document->appendChild($getToken);

        $digest = base64_encode(sha1((string) $document->C14N(), true));

        $signature = $this->signatureElement($document, $digest, $certificate->getCertificate());
        $document->documentElement->appendChild($signature);

        $signedInfo = $document->getElementsByTagName('SignedInfo')->item(0);
        $signatureNode = $document->getElementsByTagName('SignatureValue')->item(0);

        if (! $signedInfo instanceof \DOMElement || ! $signatureNode instanceof \DOMElement) {
            throw new DomainException('No fue posible construir la firma del token de boletas.');
        }

        $rawSignature = '';
        $signed = openssl_sign(
            (string) $signedInfo->C14N(),
            $rawSignature,
            $certificate->getPrivateKey(),
            OPENSSL_ALGO_SHA1,
        );

        if (! $signed) {
            throw new DomainException('No fue posible firmar la solicitud de token de boletas.');
        }

        $signatureNode->appendChild($document->createTextNode(base64_encode($rawSignature)));

        return (string) $document->saveXML();
    }

    private function signatureElement(\DOMDocument $document, string $digest, string $certificatePem): \DOMElement
    {
        $namespace = 'http://www.w3.org/2000/09/xmldsig#';
        $signature = $document->createElementNS($namespace, 'Signature');
        $signedInfo = $document->createElementNS($namespace, 'SignedInfo');

        $canonicalization = $document->createElementNS($namespace, 'CanonicalizationMethod');
        $canonicalization->setAttribute('Algorithm', 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315');

        $signatureMethod = $document->createElementNS($namespace, 'SignatureMethod');
        $signatureMethod->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#rsa-sha1');

        $reference = $document->createElementNS($namespace, 'Reference');
        $reference->setAttribute('URI', '');

        $transforms = $document->createElementNS($namespace, 'Transforms');
        $transform = $document->createElementNS($namespace, 'Transform');
        $transform->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#enveloped-signature');
        $transforms->appendChild($transform);

        $digestMethod = $document->createElementNS($namespace, 'DigestMethod');
        $digestMethod->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#sha1');
        $digestValue = $document->createElementNS($namespace, 'DigestValue');
        $digestValue->appendChild($document->createTextNode($digest));

        $reference->appendChild($transforms);
        $reference->appendChild($digestMethod);
        $reference->appendChild($digestValue);

        $signedInfo->appendChild($canonicalization);
        $signedInfo->appendChild($signatureMethod);
        $signedInfo->appendChild($reference);

        $signatureValue = $document->createElementNS($namespace, 'SignatureValue');
        $keyInfo = $document->createElementNS($namespace, 'KeyInfo');
        $x509Data = $document->createElementNS($namespace, 'X509Data');
        $x509Certificate = $document->createElementNS($namespace, 'X509Certificate');
        $x509Certificate->appendChild($document->createTextNode($this->cleanCertificate($certificatePem)));

        $x509Data->appendChild($x509Certificate);
        $keyInfo->appendChild($x509Data);

        $signature->appendChild($signedInfo);
        $signature->appendChild($signatureValue);
        $signature->appendChild($keyInfo);

        return $signature;
    }

    private function cleanCertificate(string $pem): string
    {
        return (string) preg_replace('/-----[^-]+-----|\s+/', '', $pem);
    }
}
