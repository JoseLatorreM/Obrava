<?php

namespace App\Services\Sii\Caf;

use Throwable;

/**
 * Solicita un CAF directamente al portal del SII usando el certificado del
 * emisor.
 *
 * Interpreta el resultado del flujo HTML: acepta el XML, traduce los rechazos
 * del SII y recupera el CAF cuando el rango ya había sido autorizado.
 */
final class SiiCafSolicitor
{
    private bool $attemptedSingleFolioFallback = false;

    public function __construct(
        private readonly SiiPortalHttpClient $client,
        private readonly SiiCafDebugLog $debug,
        private readonly string $environment,
    ) {}

    public function request(string $rutEmisor, int $tipoDte, int $cantidad): SiiCafRequestResult
    {
        [$rut, $dv] = $this->splitRut($rutEmisor);

        if ($rut === '' || $dv === '') {
            return SiiCafRequestResult::failure('INVALID_RUT', 'El RUT del emisor no es válido para solicitar folios.');
        }

        try {
            $flow = new SiiCafFlow($this->client, $this->debug, $this->environment);
            $response = $flow->run($rut, $dv, $tipoDte, $cantidad);
            $this->debug->save('caf-final.html', $response['body']);

            return $this->interpretFinalResponse($response, $flow, $rut, $dv, $rutEmisor, $tipoDte, $cantidad);
        } catch (SiiPortalException $exception) {
            return SiiCafRequestResult::failure($exception->errorCode, $exception->getMessage());
        } catch (Throwable $exception) {
            return SiiCafRequestResult::failure(
                $this->errorCodeFromThrowable($exception),
                'No fue posible completar la solicitud al SII: '.$exception->getMessage(),
            );
        }
    }

    /**
     * @param  array{status: int, headers: array<string, string>, body: string, url: string}  $response
     */
    private function interpretFinalResponse(
        array $response,
        SiiCafFlow $flow,
        string $rut,
        string $dv,
        string $rutEmisor,
        int $tipoDte,
        int $cantidad,
    ): SiiCafRequestResult {
        if (SiiCafRejections::waapBlocked($response['status'], $response['body'])) {
            return SiiCafRequestResult::failure(
                'WAAP_BLOCKED',
                'El SII bloqueó temporalmente la IP del servidor por seguridad. Espera unos minutos y vuelve a intentar.',
            );
        }

        $maxAutor = $flow->lastMaxAutor();

        if ($maxAutor !== null && $maxAutor < 1) {
            return SiiCafRequestResult::failure(
                'MAX_AUTOR_INSUFICIENTE',
                "El SII no autoriza folios nuevos para el tipo {$tipoDte} en este momento. Suele ocurrir cuando hay folios timbrados sin utilizar o el timbraje está bloqueado.",
                $maxAutor,
                $flow->lastFoliosDisponibles(),
            );
        }

        if (str_contains($response['body'], '<AUTORIZACION')) {
            $this->debug->save('caf.xml', $response['body']);
            $this->debug->saveRaw('caf-raw.xml', (string) ($response['rawBody'] ?? $response['body']));

            // El XML del CAF se guarda con sus bytes originales: reescribirlo en
            // UTF-8 rompería la firma del SII sobre el bloque DA.
            return SiiCafRequestResult::success((string) ($response['rawBody'] ?? $response['body']));
        }

        $hard = SiiCafRejections::hard($response['body'], $this->environment);

        if ($hard !== null) {
            return SiiCafRequestResult::failure($hard['code'], $hard['message']);
        }

        if (mb_stripos($response['body'], 'menor o igual al m') !== false) {
            if ($cantidad > 1 && ! $this->attemptedSingleFolioFallback) {
                $this->attemptedSingleFolioFallback = true;

                return $this->request($rutEmisor, $tipoDte, 1);
            }

            return SiiCafRequestResult::failure(
                'MAX_AUTOR_EXCEEDED',
                'La cantidad pedida supera el máximo que el SII autoriza por solicitud para este tipo de documento. Revisa el estado de timbraje en el portal del SII.',
                $maxAutor,
                $flow->lastFoliosDisponibles(),
            );
        }

        if (mb_stripos($response['body'], 'ya fue autorizado') !== false) {
            $recovered = $this->recoverAuthorizedRange($response['body'], $rut, $dv, $tipoDte);

            if ($recovered !== null) {
                return $recovered;
            }

            return SiiCafRequestResult::failure(
                'RANGO_YA_AUTORIZADO',
                'El SII ya autorizó este rango de folios en una solicitud anterior, pero no fue posible recuperar el XML automáticamente. Descárgalo manualmente desde el portal del SII y súbelo como CAF.',
            );
        }

        if ($this->client->requiresAuthentication($response['body'])) {
            return SiiCafRequestResult::failure(
                'SESSION_EXPIRED',
                'La sesión del SII expiró durante la solicitud. Vuelve a intentar en unos minutos.',
            );
        }

        return SiiCafRequestResult::failure(
            'UNKNOWN',
            'El SII no entregó el CAF. Respondió: "'.SiiPortalHtml::visibleText($response['body']).'"',
        );
    }

    private function recoverAuthorizedRange(string $html, string $rut, string $dv, int $tipoDte): ?SiiCafRequestResult
    {
        if (preg_match('/ya fue autorizado el rango desde\s+(\d+)\s+hasta\s+(\d+)/i', $html, $matches) !== 1) {
            return null;
        }

        $desde = (int) $matches[1];
        $hasta = (int) $matches[2];

        $response = $this->client->postForm('/cvc_cgi/dte/of_genera_archivo', [
            'RUT_EMP' => $rut,
            'DV_EMP' => $dv,
            'COD_DOCTO' => (string) $tipoDte,
            'FOLIO_INI' => (string) $desde,
            'FOLIO_FIN' => (string) $hasta,
            'FECHA' => now()->format('Y-m-d'),
            'ACEPTAR' => 'AQUI',
        ]);
        $this->debug->save('recovery.xml', $response['body']);

        if (str_contains($response['body'], '<AUTORIZACION')) {
            $this->debug->saveRaw('recovery-raw.xml', (string) ($response['rawBody'] ?? $response['body']));

            return SiiCafRequestResult::success((string) ($response['rawBody'] ?? $response['body']));
        }

        return null;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitRut(string $rutEmisor): array
    {
        $clean = strtoupper((string) preg_replace('/[^0-9K]/i', '', $rutEmisor));

        if (strlen($clean) < 2) {
            return ['', ''];
        }

        return [substr($clean, 0, -1), substr($clean, -1)];
    }

    private function errorCodeFromThrowable(Throwable $exception): string
    {
        $message = mb_strtolower($exception->getMessage());

        if (str_contains($message, 'unknown ca') || str_contains($message, 'cert_untrusted') || str_contains($message, 'unknown_ca')) {
            return 'SSL_CERT_CHAIN';
        }

        if (str_contains($message, 'certificate has expired') || str_contains($message, 'cert_has_expired')) {
            return 'SSL_CERT_EXPIRED';
        }

        if (str_contains($message, 'ssl') || str_contains($message, 'tls')) {
            return 'SSL_ERROR';
        }

        return 'NETWORK_ERROR';
    }
}
