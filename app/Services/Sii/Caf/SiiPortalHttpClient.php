<?php

namespace App\Services\Sii\Caf;

use Derafu\Certificate\Contract\CertificateInterface;
use RuntimeException;

/**
 * Sesión autenticada del portal SII.
 *
 * Añade al transporte el inicio de sesión con certificado, el manejo de
 * "demasiadas sesiones" y la pantalla de representación electrónica.
 */
final class SiiPortalHttpClient
{
    private string $baseHost;

    private SiiPortalTransport $transport;

    public function __construct(
        string $environment,
        CertificateInterface $certificate,
        int $requestTimeout = 30,
        int $connectTimeout = 15,
    ) {
        $this->baseHost = $environment === 'produccion' ? 'palena.sii.cl' : 'maullin.sii.cl';
        $this->transport = new SiiPortalTransport(
            baseHost: $this->baseHost,
            certificate: $certificate,
            requestTimeout: $requestTimeout,
            connectTimeout: $connectTimeout,
        );
    }

    public function baseHost(): string
    {
        return $this->baseHost;
    }

    public function cookieJar(): string
    {
        return $this->transport->cookieJar();
    }

    public function setCookieJar(string $cookieJar): void
    {
        $this->transport->setCookieJar($cookieJar);
    }

    /**
     * @param  array<string, string>  $headers
     * @return array{status: int, headers: array<string, string>, body: string, url: string}
     */
    public function request(string $url, string $method = 'GET', ?string $body = null, array $headers = []): array
    {
        return $this->transport->request($url, $method, $body, $headers);
    }

    /**
     * @param  array<string, string>  $fields
     * @return array{status: int, headers: array<string, string>, body: string, url: string}
     */
    public function postForm(string $action, array $fields, ?string $referer = null): array
    {
        return $this->transport->postForm($action, $fields, $referer);
    }

    /**
     * @return array{response: array{status: int, headers: array<string, string>, body: string, url: string}, lastLocationUrl: string|null}
     */
    public function followRedirects(array $response, int $maxRedirects = 8): array
    {
        return $this->transport->followRedirects($response, $maxRedirects);
    }

    public function resolveUrl(string $location, string $baseUrl): string
    {
        return SiiPortalUrl::resolve($location, $baseUrl, $this->baseHost);
    }

    /**
     * Garantiza una sesión autenticada en el portal para la ruta indicada.
     *
     * @return array{status: int, headers: array<string, string>, body: string, url: string}
     */
    public function ensureSession(string $targetPath): array
    {
        $targetUrl = "https://{$this->baseHost}{$targetPath}";
        $response = $this->request($targetUrl);
        $redirected = $this->followRedirects($response);
        $response = $redirected['response'];
        $response = $this->handleSessionBootstrap($response);

        if ($this->hasTooManySessions($response['body'])) {
            $response = $this->retryAfterClosingSessions($targetUrl, $response['body']);

            if ($this->hasTooManySessions($response['body'])) {
                throw new SiiPortalException(
                    'SESSION_LIMIT',
                    'El SII tiene demasiadas sesiones abiertas para este RUT. Espera unos 30 minutos o ciérralas manualmente en el portal.',
                );
            }
        }

        if ($this->requiresAuthentication($response['body'])) {
            $login = $this->loginWithCertificate($redirected['lastLocationUrl']);

            if ($login !== null) {
                $response = $this->handleSessionBootstrap($login);

                if ($this->hasTooManySessions($response['body'])) {
                    $response = $this->retryAfterClosingSessions($targetUrl, $response['body']);

                    if ($this->hasTooManySessions($response['body'])) {
                        throw new SiiPortalException(
                            'SESSION_LIMIT',
                            'El SII tiene demasiadas sesiones abiertas para este RUT. Espera unos 30 minutos o ciérralas manualmente en el portal.',
                        );
                    }
                }
            }
        }

        if (str_contains($response['body'], 'ESCOJA COMO DESEA INGRESAR')) {
            if (preg_match('/<a\s+href="([^"]+)"[^>]*>\s*Continuar\s*<\/a>/i', $response['body'], $matches) === 1) {
                $continueUrl = $this->resolveUrl(html_entity_decode($matches[1]), $targetUrl);
                $response = $this->followRedirects($this->request($continueUrl))['response'];
            }
        }

        if (str_contains($response['body'], '/cvc_cgi/dte/af_anular1')) {
            return $this->followRedirects($this->request($targetUrl))['response'];
        }

        return $response;
    }

    public function requiresAuthentication(string $body): bool
    {
        return str_contains($body, 'Autenticaci')
            || str_contains($body, 'autInicioDTE.cgi')
            || str_contains($body, 'cgi_AUT2000')
            || str_contains($body, '302 Found');
    }

    /**
     * El portal SII devuelve una página AUT2000 que setea la cookie
     * NETSCAPE_LIVEWIRE.locexp con JavaScript y redirige con location.replace.
     * cURL no ejecuta JS, así que emulamos ambos pasos.
     *
     * @param  array{status: int, headers: array<string, string>, body: string, url: string}  $response
     * @return array{status: int, headers: array<string, string>, body: string, url: string}
     */
    private function handleSessionBootstrap(array $response): array
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $body = $response['body'];

            // Solo la página AUT2000 que inicializa la cookie de sesión.
            // IngresoCertificado.html también trae un location.replace de
            // fallback a http://www.sii.cl y no debe seguirse.
            if (! str_contains($body, 'NETSCAPE_LIVEWIRE.locexp')) {
                return $response;
            }

            if (preg_match('/location\.replace\(\s*[\'"]([^\'"]+)[\'"]\s*\)/i', $body, $matches) !== 1) {
                return $response;
            }

            $nextUrl = html_entity_decode($matches[1]);

            if (! str_contains($nextUrl, 'sii.cl')) {
                return $response;
            }

            $cookies = trim($this->cookieJar());
            $this->setCookieJar(
                ($cookies !== '' ? $cookies.'; ' : '')
                .'NETSCAPE_LIVEWIRE.locexp='.gmdate('D, d M Y H:i:s \G\M\T', time() + 7200)
            );

            $response = $this->followRedirects($this->request($nextUrl))['response'];
        }

        return $response;
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: string, url: string}|null
     */
    private function loginWithCertificate(?string $lastLocationUrl): ?array
    {
        if ($lastLocationUrl === null) {
            return null;
        }

        $query = parse_url($lastLocationUrl, PHP_URL_QUERY);

        if (! is_string($query) || $query === '') {
            return null;
        }

        $reference = rawurldecode($query);
        $loginUrl = "https://herculesr.sii.cl/cgi_AUT2000/CAutInicio.cgi?{$reference}";
        $body = http_build_query(['referencia' => $reference], '', '&', PHP_QUERY_RFC3986);

        $response = $this->request($loginUrl, 'POST', $body, [
            'Content-Type' => 'application/x-www-form-urlencoded',
            'Referer' => $loginUrl,
        ]);

        return $this->followRedirects($response)['response'];
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: string, url: string}
     */
    private function retryAfterClosingSessions(string $targetUrl, string $body): array
    {
        $closed = $this->tryForceCloseSessions($body);

        if (! $closed) {
            return $this->request($targetUrl);
        }

        return $this->followRedirects($this->request($targetUrl))['response'];
    }

    private function tryForceCloseSessions(string $body): bool
    {
        if (preg_match('/<form[^>]+action=["\']([^"\']*(?:CierraAnt|cerrar|Logout|anular)[^"\']*)/i', $body, $matches) === 1) {
            $inputs = SiiPortalHtml::inputValues($body);
            $inputs['ACEPTAR'] = 'Aceptar';

            try {
                $this->postForm(html_entity_decode($matches[1]), $inputs);

                return true;
            } catch (RuntimeException) {
                return false;
            }
        }

        if (preg_match('/href=["\']([^"\']*CierraAnt[^"\']*)/i', $body, $matches) === 1) {
            try {
                $this->request($this->resolveUrl(html_entity_decode($matches[1]), "https://{$this->baseHost}/"));

                return true;
            } catch (RuntimeException) {
                return false;
            }
        }

        return false;
    }

    private function hasTooManySessions(string $body): bool
    {
        $text = SiiPortalHtml::visibleText($body, 4000);

        return str_contains($text, 'superado el m')
            || mb_stripos($text, 'superado el máximo') !== false;
    }
}
