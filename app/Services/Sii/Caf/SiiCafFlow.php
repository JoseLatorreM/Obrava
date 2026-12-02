<?php

namespace App\Services\Sii\Caf;

/**
 * Recorre el formulario multi-paso de solicitud de folios del SII.
 *
 * Separa el flujo HTML de la interpretación del resultado para mantener cada
 * archivo pequeño y poder probar el recorrido por partes.
 */
final class SiiCafFlow
{
    private ?int $lastMaxAutor = null;

    private ?int $lastFoliosDisponibles = null;

    public function __construct(
        private readonly SiiPortalHttpClient $client,
        private readonly SiiCafDebugLog $debug,
        private readonly string $environment,
    ) {}

    /**
     * @return array{status: int, headers: array<string, string>, body: string, url: string}
     */
    public function run(string $rut, string $dv, int $tipoDte, int $cantidad): array
    {
        $auth = $this->client->ensureSession('/cvc_cgi/dte/of_solicita_folios');
        $this->debug->save('step0-ensure-session.html', $auth['body']);

        if ($this->client->requiresAuthentication($auth['body'])) {
            return $auth;
        }

        $formAction = SiiPortalHtml::formAction($auth['body']) ?? '/cvc_cgi/dte/of_solicita_folios';
        $hidden = SiiPortalHtml::inputValues($auth['body']);

        $response = $this->client->postForm($formAction, array_merge($hidden, [
            'RUT_EMP' => $rut,
            'DV_EMP' => $dv,
            'COD_DOCTO' => (string) $tipoDte,
            'CANTIDAD' => (string) $cantidad,
        ]));
        $this->debug->save('step1-solicitud.html', $response['body']);

        if (SiiCafRejections::hard($response['body'], $this->environment) !== null) {
            return $response;
        }

        return $this->processMultiStepFlow($response, $rut, $dv, $tipoDte, $cantidad);
    }

    public function lastMaxAutor(): ?int
    {
        return $this->lastMaxAutor;
    }

    public function lastFoliosDisponibles(): ?int
    {
        return $this->lastFoliosDisponibles;
    }

    /**
     * @param  array{status: int, headers: array<string, string>, body: string, url: string}  $response
     * @return array{status: int, headers: array<string, string>, body: string, url: string}
     */
    private function processMultiStepFlow(array $response, string $rut, string $dv, int $tipoDte, int $cantidad): array
    {
        $html = $response['body'];

        if (SiiCafRejections::hard($html, $this->environment) !== null) {
            return $response;
        }

        $realFormAction = SiiPortalHtml::formAction($html);

        if ($realFormAction !== null && str_contains($realFormAction, 'of_confirma_folio')) {
            return $this->processStep3($response, $rut, $dv, $tipoDte, $cantidad);
        }

        if (str_contains($html, 'of_solicita_folios_dcto')) {
            $formAction = SiiPortalHtml::formAction($html) ?? '/cvc_cgi/dte/of_solicita_folios_dcto';
            $hidden = SiiPortalHtml::inputValues($html);

            $response = $this->client->postForm($formAction, array_merge($hidden, [
                'RUT_EMP' => $rut,
                'DV_EMP' => $dv,
            ]));
            $html = $response['body'];
            $this->debug->save('step2-tipo-documento.html', $html);

            if (SiiCafRejections::hard($html, $this->environment) !== null) {
                return $response;
            }

            if (str_contains($html, 'COD_DOCTO')) {
                $selectFields = array_merge(SiiPortalHtml::inputValues($html), [
                    'RUT_EMP' => $rut,
                    'DV_EMP' => $dv,
                    'COD_DOCTO' => (string) $tipoDte,
                    'CANT_DOCTOS' => '',
                ]);

                $response = $this->client->postForm('/cvc_cgi/dte/of_solicita_folios_dcto', $selectFields);
                $html = $response['body'];
                $this->debug->save('step2b-seleccion.html', $html);

                if (SiiCafRejections::hard($html, $this->environment) !== null) {
                    return $response;
                }
            }

            $response = $this->processStep3($response, $rut, $dv, $tipoDte, $cantidad);
        }

        return $response;
    }

    /**
     * @param  array{status: int, headers: array<string, string>, body: string, url: string}  $response
     * @return array{status: int, headers: array<string, string>, body: string, url: string}
     */
    private function processStep3(array $response, string $rut, string $dv, int $tipoDte, int $cantidad): array
    {
        $html = $response['body'];

        if (SiiCafRejections::hard($html, $this->environment) !== null) {
            return $response;
        }

        $formAction = SiiPortalHtml::formAction($html) ?? '/cvc_cgi/dte/of_confirma_folio';
        $inputs = SiiPortalHtml::inputValues($html);

        $hasMaxAutor = isset($inputs['MAX_AUTOR']) && $inputs['MAX_AUTOR'] !== '';
        $maxAutor = $hasMaxAutor ? (int) $inputs['MAX_AUTOR'] : $cantidad;
        $foliosDisponibles = (int) ($inputs['FOLIOS_DISP'] ?? 0);

        $this->lastMaxAutor = $maxAutor;
        $this->lastFoliosDisponibles = $hasMaxAutor ? $foliosDisponibles : null;

        if ($hasMaxAutor && $maxAutor < 1) {
            return $response;
        }

        $cantidadReal = max(1, min($cantidad, max(1, $maxAutor)));

        $response = $this->client->postForm($formAction, array_merge($inputs, [
            'RUT_EMP' => $rut,
            'DV_EMP' => $dv,
            'COD_DOCTO' => (string) $tipoDte,
            'CANT_DOCTOS' => (string) $cantidadReal,
            'ACEPTAR' => 'Solicitar Numeración',
        ]));
        $html = $response['body'];
        $this->debug->save('step3-solicitar-numeracion.html', $html);

        if (str_contains($html, 'of_confirma_folio')) {
            $response = $this->processConfirmFolio($response);
            $html = $response['body'];
        }

        if (str_contains($html, 'of_genera_folio')) {
            return $this->processGeneraFolio($response);
        }

        return $response;
    }

    /**
     * @param  array{status: int, headers: array<string, string>, body: string, url: string}  $response
     * @return array{status: int, headers: array<string, string>, body: string, url: string}
     */
    private function processConfirmFolio(array $response): array
    {
        $html = $response['body'];
        $formAction = SiiPortalHtml::formAction($html) ?? '/cvc_cgi/dte/of_confirma_folio';
        $inputs = SiiPortalHtml::inputValues($html);

        $folioInicial = $inputs['FOLIO_INICIAL'] ?? '';

        $response = $this->client->postForm($formAction, array_merge($inputs, [
            'FOLIO_INICIAL' => $folioInicial !== '' ? $folioInicial : '1',
            'ACEPTAR' => 'Confirmar Folio Inicial',
        ]));
        $this->debug->save('step4-confirmar-folio.html', $response['body']);

        return $response;
    }

    /**
     * @param  array{status: int, headers: array<string, string>, body: string, url: string}  $response
     * @return array{status: int, headers: array<string, string>, body: string, url: string}
     */
    private function processGeneraFolio(array $response): array
    {
        $html = $response['body'];
        $formAction = SiiPortalHtml::formAction($html) ?? '/cvc_cgi/dte/of_genera_folio';
        $inputs = SiiPortalHtml::inputValues($html);

        $maxAutor = (int) ($inputs['MAX_AUTOR'] ?? 0);
        $maxAutor = $maxAutor > 0 ? $maxAutor : 999;
        $folioInicial = max(1, (int) ($inputs['FOLIO_INI'] ?? 1));
        $cantidadOriginal = max(1, (int) ($inputs['CANT_DOCTOS'] ?? 1));
        $cantidadReal = max(1, min($cantidadOriginal, $maxAutor));

        $response = $this->client->postForm($formAction, array_merge($inputs, [
            'CANT_DOCTOS' => (string) $cantidadReal,
            'FOLIO_FIN' => (string) ($folioInicial + $cantidadReal - 1),
            'ACEPTAR' => 'Obtener Folios',
        ]));
        $html = $response['body'];
        $this->debug->save('step5-generar-folio.html', $html);

        if (mb_stripos($html, 'ya fue autorizado') !== false) {
            return $response;
        }

        if (! str_contains($html, '<AUTORIZACION') && str_contains($html, 'of_genera_archivo')) {
            return $this->processGeneraArchivo(
                $response,
                SiiPortalHtml::inputValues($html),
                SiiPortalHtml::formAction($html) ?? '/cvc_cgi/dte/of_genera_archivo',
            );
        }

        return $response;
    }

    /**
     * @param  array{status: int, headers: array<string, string>, body: string, url: string}  $response
     * @param  array<string, string>  $retryInputs
     * @return array{status: int, headers: array<string, string>, body: string, url: string}
     */
    private function processGeneraArchivo(array $response, array $retryInputs, string $retryFormAction): array
    {
        $html = $response['body'];
        $formAction = SiiPortalHtml::formAction($html) ?? '/cvc_cgi/dte/of_genera_archivo';
        $inputs = SiiPortalHtml::inputValues($html);

        $response = $this->client->postForm($formAction, array_merge($inputs, ['ACEPTAR' => 'AQUI']));
        $html = $response['body'];
        $this->debug->save('step6-generar-archivo.html', $html);

        if (! str_contains($html, '<AUTORIZACION') && str_contains($html, 'DTE-OFGA')) {
            foreach ([3, 6, 9] as $delay) {
                sleep($delay);

                $response = $this->client->postForm($retryFormAction, array_merge($retryInputs, ['ACEPTAR' => 'AQUI']));
                $html = $response['body'];
                $this->debug->save("step6b-reintento-{$delay}.html", $html);

                if (str_contains($html, '<AUTORIZACION') || ! str_contains($html, 'DTE-OFGA')) {
                    break;
                }
            }
        }

        if (! str_contains($html, '<AUTORIZACION') && str_contains($html, 'of_genera_archivo')) {
            $formAction2 = SiiPortalHtml::formAction($html) ?? '/cvc_cgi/dte/of_genera_archivo';
            $response = $this->client->postForm($formAction2, array_merge(SiiPortalHtml::inputValues($html), ['ACEPTAR' => 'AQUI']));
            $this->debug->save('step6c-archivo-final.html', $response['body']);
        }

        return $response;
    }
}
