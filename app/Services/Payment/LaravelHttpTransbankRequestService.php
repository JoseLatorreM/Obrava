<?php

namespace App\Services\Payment;

use Illuminate\Support\Facades\Http;
use Psr\Http\Message\ResponseInterface;
use Transbank\Contracts\RequestService;
use Transbank\Utils\TransbankApiRequest;
use Transbank\Webpay\Exceptions\WebpayRequestException;
use Transbank\Webpay\Options;

class LaravelHttpTransbankRequestService implements RequestService
{
    private ?ResponseInterface $lastResponse = null;

    private ?TransbankApiRequest $lastRequest = null;

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws WebpayRequestException
     */
    public function request(
        string $method,
        string $endpoint,
        array $payload,
        Options $options,
    ): array {
        $baseUrl = rtrim($options->getApiBaseUrl(), '/');
        $cleanEndpoint = '/'.ltrim($endpoint, '/');
        $this->lastRequest = new TransbankApiRequest(
            $method,
            $options->getApiBaseUrl(),
            $endpoint,
            $payload,
            $options->getHeaders()
        );

        $pending = Http::baseUrl($baseUrl)
            ->acceptJson()
            ->asJson()
            ->withHeaders($options->getHeaders())
            ->timeout(max(5, $options->getTimeout()));

        $upperMethod = strtoupper($method);
        $response = match ($upperMethod) {
            'POST' => $pending->post($cleanEndpoint, $payload),
            'PUT' => $pending->put($cleanEndpoint, $payload),
            'DELETE' => $pending->delete($cleanEndpoint, $payload),
            default => $pending->get($cleanEndpoint, $payload),
        };

        $this->lastResponse = $response->toPsrResponse();

        if (! $response->successful()) {
            $json = $response->json();
            $tbkError = is_array($json) && isset($json['error_message'])
                ? (string) $json['error_message']
                : $response->body();

            throw new WebpayRequestException(
                "Error HTTP {$response->status()} al comunicar con Transbank Webpay.",
                $tbkError,
                $response->status(),
                $this->lastRequest
            );
        }

        $decoded = $response->json();

        return is_array($decoded) ? $decoded : [];
    }

    public function getLastResponse(): ?ResponseInterface
    {
        return $this->lastResponse;
    }

    public function getLastRequest(): ?TransbankApiRequest
    {
        return $this->lastRequest;
    }
}
