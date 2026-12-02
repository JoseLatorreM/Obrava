<?php

namespace App\Services\Sii\Caf;

use Derafu\Certificate\Contract\CertificateInterface;

/**
 * Transporte HTTP del portal SII: cURL con certificado cliente, cookies y
 * redirecciones manuales. No conoce el flujo de folios.
 */
final class SiiPortalTransport
{
    private const RETRY_DELAYS = [2, 4, 8];

    private const RETRYABLE_CURL_ERRORS = [7, 28, 52, 55, 56];

    private string $cookieJar = '';

    private SiiPortalCertificateFiles $certificateFiles;

    public function __construct(
        private readonly string $baseHost,
        CertificateInterface $certificate,
        private readonly int $requestTimeout = 30,
        private readonly int $connectTimeout = 15,
    ) {
        $this->certificateFiles = new SiiPortalCertificateFiles($certificate);
        $this->certificateFiles->cleanupOldFiles();
    }

    public function __destruct()
    {
        $this->certificateFiles->cleanup();
    }

    public function cookieJar(): string
    {
        return $this->cookieJar;
    }

    public function setCookieJar(string $cookieJar): void
    {
        $this->cookieJar = $cookieJar;
    }

    /**
     * @param  array<string, string>  $headers
     * @return array{status: int, headers: array<string, string>, body: string, rawBody: string, url: string, error: string|null, errno: int}
     */
    public function request(string $url, string $method = 'GET', ?string $body = null, array $headers = []): array
    {
        $lastError = '';

        // Los POST no se reintentan: si el SII alcanzó a autorizar los folios y
        // la respuesta se perdió, un segundo intento crearía otro rango. El
        // siguiente intento del usuario recupera el rango con "ya fue autorizado".
        $attempts = strtoupper($method) === 'GET' ? count(self::RETRY_DELAYS) + 1 : 1;

        for ($attempt = 0; $attempt < $attempts; $attempt++) {
            if ($attempt > 0) {
                sleep(self::RETRY_DELAYS[$attempt - 1]);
            }

            $response = $this->doRequest($url, $method, $body, $headers);

            if (in_array($response['status'], [502, 503, 504], true)) {
                $lastError = "HTTP {$response['status']}";

                continue;
            }

            if ($response['error'] === null) {
                return $response;
            }

            if (! in_array($response['errno'], self::RETRYABLE_CURL_ERRORS, true)) {
                throw new SiiPortalException($this->curlErrorCode($response['errno']), $response['error']);
            }

            $lastError = $response['error'];
        }

        throw new SiiPortalException('NETWORK_ERROR', "No fue posible conectar con el SII: {$lastError}");
    }

    /**
     * @param  array<string, string>  $fields
     * @return array{status: int, headers: array<string, string>, body: string, rawBody: string, url: string, error: string|null, errno: int}
     */
    public function postForm(string $action, array $fields, ?string $referer = null): array
    {
        $url = SiiPortalUrl::resolve($action, "https://{$this->baseHost}/", $this->baseHost);
        $body = http_build_query(
            array_map(static fn (mixed $value): string => (string) ($value ?? ''), $fields),
            '',
            '&',
            PHP_QUERY_RFC3986,
        );

        return $this->request(
            $url,
            'POST',
            $body,
            array_filter([
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Referer' => $referer,
            ]),
        );
    }

    /**
     * @return array{response: array{status: int, headers: array<string, string>, body: string, rawBody: string, url: string}, lastLocationUrl: string|null}
     */
    public function followRedirects(array $response, int $maxRedirects = 8): array
    {
        $redirects = 0;
        $lastLocationUrl = null;

        while (
            in_array($response['status'], [301, 302, 303, 307, 308], true)
            && isset($response['headers']['location'])
            && $redirects < $maxRedirects
        ) {
            $nextUrl = SiiPortalUrl::resolve($response['headers']['location'], $response['url'], $this->baseHost);
            $lastLocationUrl = $nextUrl;
            $response = $this->request($nextUrl);
            $redirects++;
        }

        return ['response' => $response, 'lastLocationUrl' => $lastLocationUrl];
    }

    /**
     * @param  array<string, string>  $headers
     * @return array{status: int, headers: array<string, string>, body: string, rawBody: string, url: string, error: string|null, errno: int}
     */
    private function doRequest(string $url, string $method, ?string $body, array $headers): array
    {
        $handle = curl_init();

        if ($handle === false) {
            return $this->failedResponse($url, 'No fue posible iniciar cURL.', 0);
        }

        $responseHeaders = [];
        $setCookies = [];
        $isPost = strtoupper($method) === 'POST';

        curl_setopt_array($handle, $this->curlOptions($url, $isPost, $body, $headers, $responseHeaders, $setCookies));

        $rawBody = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $errno = curl_errno($handle);
        $error = curl_error($handle);

        curl_close($handle);

        if (! is_string($rawBody)) {
            return $this->failedResponse($url, $error !== '' ? $error : 'Respuesta vacía del SII.', $errno);
        }

        $this->mergeCookies($setCookies);

        return [
            'status' => $status,
            'headers' => $responseHeaders,
            'body' => $this->decodeBody($rawBody, $responseHeaders, $url),
            'rawBody' => $rawBody,
            'url' => $url,
            'error' => null,
            'errno' => 0,
        ];
    }

    /**
     * @param  array<string, string>  $headers
     * @param  array<string, string>  $responseHeaders
     * @param  list<string>  $setCookies
     * @return array<int, mixed>
     */
    private function curlOptions(
        string $url,
        bool $isPost,
        ?string $body,
        array $headers,
        array &$responseHeaders,
        array &$setCookies,
    ): array {
        // El SII se comporta mejor con TLS 1.2 exacto: se fija como mínimo y
        // máximo cuando libcurl expone la constante de máximo.
        $tlsVersion = CURL_SSLVERSION_TLSv1_2;

        if (defined('CURL_SSLVERSION_MAX_TLSv1_2')) {
            $tlsVersion |= CURL_SSLVERSION_MAX_TLSv1_2;
        }

        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADER => false,
            CURLOPT_ENCODING => '',
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_TIMEOUT => $this->requestTimeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSLVERSION => $tlsVersion,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_SSLCERT => $this->certificateFiles->certificatePath(),
            CURLOPT_SSLCERTTYPE => 'PEM',
            CURLOPT_SSLKEY => $this->certificateFiles->privateKeyPath(),
            CURLOPT_SSLKEYTYPE => 'PEM',
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => SiiPortalRequestHeaders::build($this->baseHost, $this->cookieJar, $isPost, $headers),
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$responseHeaders, &$setCookies): int {
                if (str_starts_with($line, 'HTTP/')) {
                    $responseHeaders = [];
                    $setCookies = [];

                    return strlen($line);
                }

                if (str_contains($line, ':')) {
                    [$key, $value] = explode(':', $line, 2);
                    $key = strtolower(trim($key));
                    $value = trim($value);

                    if ($key === 'set-cookie') {
                        $setCookies[] = $value;
                    } else {
                        $responseHeaders[$key] = $value;
                    }
                }

                return strlen($line);
            },
        ];

        // El SII todavía presenta cadenas y cifrados antiguos. En OpenSSL se
        // baja el nivel de seguridad para permitir el handshake; en LibreSSL o
        // Secure Transport se deja la configuración por defecto de cURL.
        $sslBackend = (string) (curl_version()['ssl_version'] ?? '');

        if (str_contains($sslBackend, 'OpenSSL')) {
            $options[CURLOPT_SSL_CIPHER_LIST] = 'DEFAULT@SECLEVEL=0';
        }

        if (defined('CURLSSLOPT_ALLOW_BEAST')) {
            $options[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_ALLOW_BEAST;
        }

        if ($isPost) {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $body ?? '';
        }

        return $options;
    }

    /**
     * @param  list<string>  $setCookies
     */
    private function mergeCookies(array $setCookies): void
    {
        $jar = [];

        foreach (explode(';', $this->cookieJar) as $pair) {
            $parts = explode('=', $pair, 2);

            if (count($parts) === 2 && trim($parts[0]) !== '') {
                $jar[trim($parts[0])] = trim($parts[1]);
            }
        }

        foreach ($setCookies as $cookie) {
            $pair = explode(';', $cookie, 2)[0] ?? '';
            $parts = explode('=', $pair, 2);

            if (count($parts) === 2 && trim($parts[0]) !== '') {
                $jar[trim($parts[0])] = trim($parts[1]);
            }
        }

        $this->cookieJar = implode('; ', array_map(
            static fn (string $key, string $value): string => "{$key}={$value}",
            array_keys($jar),
            array_values($jar),
        ));
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function decodeBody(string $body, array $headers, string $url): string
    {
        $contentType = strtolower($headers['content-type'] ?? '');
        $isSiiUrl = str_contains($url, 'sii.cl');
        $isUtf8 = str_contains($contentType, 'utf-8');
        $isLatin1 = str_contains($contentType, 'iso-8859-1') || str_contains($contentType, 'latin1');

        if ($isLatin1 || ($isSiiUrl && ! $isUtf8)) {
            return mb_convert_encoding($body, 'UTF-8', 'ISO-8859-1');
        }

        return $body;
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: string, rawBody: string, url: string, error: string, errno: int}
     */
    private function failedResponse(string $url, string $error, int $errno): array
    {
        return [
            'status' => 0,
            'headers' => [],
            'body' => '',
            'rawBody' => '',
            'url' => $url,
            'error' => $error,
            'errno' => $errno,
        ];
    }

    private function curlErrorCode(int $errno): string
    {
        return match ($errno) {
            35, 51, 58, 59, 60, 77, 83 => 'SSL_ERROR',
            default => 'NETWORK_ERROR',
        };
    }

}
