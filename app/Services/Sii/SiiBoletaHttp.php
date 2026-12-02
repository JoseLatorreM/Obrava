<?php

namespace App\Services\Sii;

use App\Models\SiiEmitter;

/**
 * Transporte HTTP del API REST de boletas del SII.
 */
class SiiBoletaHttp
{
    public const USER_AGENT = 'Mozilla/4.0 (compatible; PROG 1.0; OBRAVA)';

    private const MAX_RETRIES = 3;

    public function authBase(SiiEmitter $emitter): string
    {
        return $emitter->environment === 'produccion'
            ? 'https://api.sii.cl/recursos/v1'
            : 'https://apicert.sii.cl/recursos/v1';
    }

    public function uploadBase(SiiEmitter $emitter): string
    {
        return $emitter->environment === 'produccion'
            ? 'https://rahue.sii.cl/recursos/v1'
            : 'https://pangal.sii.cl/recursos/v1';
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<string, mixed>|null  $fields
     * @return array{0: int, 1: string}
     */
    public function request(
        string $url,
        string $method,
        array $headers,
        ?array $fields = null,
        ?string $rawBody = null,
    ): array {
        $lastBody = '';
        $lastStatus = 0;

        for ($attempt = 0; $attempt < self::MAX_RETRIES; $attempt++) {
            $handle = curl_init();
            if ($handle === false) {
                $lastBody = 'No fue posible iniciar cURL.';
                continue;
            }

            $options = [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 30,
                CURLOPT_TIMEOUT => 120,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ];

            if ($method === 'POST') {
                $options[CURLOPT_POST] = true;
                $options[CURLOPT_POSTFIELDS] = $fields ?? $rawBody ?? '';
            }

            curl_setopt_array($handle, $options);
            $body = curl_exec($handle);
            $lastStatus = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
            $error = curl_error($handle);

            if (is_string($body) && $body !== '' && $body !== 'Error 500') {
                return [$lastStatus, $body];
            }

            $lastBody = is_string($body) ? $body : $error;
        }

        return [$lastStatus, $lastBody];
    }

    /**
     * @return array<string, mixed>
     */
    public function decode(string $body): array
    {
        $data = json_decode($body, true);

        return is_array($data) ? $data : [];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function errorMessage(array $data, string $raw): string
    {
        $message = $data['glosa'] ?? $data['mensaje'] ?? $data['error'] ?? $data['descripcion'] ?? null;

        if (is_string($message) && trim($message) !== '') {
            return mb_substr($message, 0, 490);
        }

        return mb_substr(trim(strip_tags($raw)), 0, 490);
    }

    public function xmlValue(string $xml, string $tag): string
    {
        if (trim($xml) === '') {
            return '';
        }

        $document = new \DOMDocument;

        if (! @$document->loadXML($xml)) {
            return '';
        }

        $nodes = $document->getElementsByTagName($tag);

        return $nodes->count() > 0 ? trim((string) $nodes->item(0)?->nodeValue) : '';
    }
}
