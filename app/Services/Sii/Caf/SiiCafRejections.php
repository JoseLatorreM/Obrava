<?php

namespace App\Services\Sii\Caf;

/**
 * Reconoce las páginas de rechazo del SII que no son un error de red.
 *
 * El SII responde con HTML distinto para cada causal: timbraje bloqueado,
 * verificación de actividades pendiente, empresa no autorizada, usuario sin
 * permisos o trámite presencial. Traducirlas evita mostrar un "error
 * desconocido" que obliga a reproducir el fallo con debug.
 */
final class SiiCafRejections
{
    /**
     * @return array{code: string, message: string}|null
     */
    public static function hard(string $html, string $environment): ?array
    {
        if (preg_match('/no\s+registra\s+Verificaci.{0,8}n\s+de\s+Actividades/i', $html) === 1) {
            return [
                'code' => 'VERIFICACION_ACTIVIDADES_PENDIENTE',
                'message' => 'El RUT no tiene registrada la Verificación de Actividades para este tipo de documento. Realízala en el portal del SII antes de pedir folios.',
            ];
        }

        $text = SiiPortalHtml::visibleText($html, 4000);

        if (preg_match('/NO\s+(?:SE\s+)?AUTORIZA\s+TIMBRAJE/i', $text) === 1) {
            return [
                'code' => 'TIMBRAJE_BLOQUEADO',
                'message' => self::timbrajeReason($text)
                    ?? 'El SII no autoriza el timbraje. Suele ocurrir por exceso de folios sin usar o por situaciones tributarias pendientes. Revisa SII → Factura Electrónica → Solicitud de Timbraje.',
            ];
        }

        if (
            preg_match('/deber.{0,8}\s*presentarse\s+en\s+la\s+oficina\s+del\s+SII/i', $text) === 1
            || (preg_match('/no\s+cumple\s+con\s+los\s+requisitos/i', $text) === 1
                && preg_match('/asistencia\s+de\s+un\s+funcionario/i', $text) === 1)
        ) {
            return [
                'code' => 'REQUIERE_TRAMITE_PRESENCIAL',
                'message' => 'El SII exige completar la inscripción en Factura Electrónica de forma presencial. El representante legal debe ir con su cédula a la oficina del SII del domicilio de la empresa.',
            ];
        }

        if (preg_match('/(la\s+)?empresa\s+no\s+est.{0,8}\s*autorizada\s+para\s+operar/i', $text) === 1) {
            return [
                'code' => 'EMPRESA_NO_AUTORIZADA',
                'message' => "La empresa no está autorizada para operar como emisora electrónica en el ambiente [{$environment}]. El SII debe autorizarla antes de entregar folios.",
            ];
        }

        if (preg_match('/no\s+est.{0,8}\s*autorizado\s+para\s+ingresar\s+a\s+esta\s+opci.{0,8}n/i', $text) === 1) {
            return [
                'code' => 'NO_AUTORIZADO_INGRESAR_OPCION',
                'message' => "El SII respondió «no está autorizado para ingresar a esta opción» en el ambiente [{$environment}]. Lo más frecuente es que la empresa aún no esté autorizada como emisora electrónica o que falte la Verificación de Actividades del RUT.",
            ];
        }

        if (preg_match('/no\s+tiene\s+permiso\s+en\s+(la\s+)?empresa|usuario\s+no\s+autorizado\s+para\s+(la\s+)?empresa|no\s+est.{0,8}\s*autorizado\s+para\s+operar\s+en\s+la\s+empresa/i', $text) === 1) {
            return [
                'code' => 'USUARIO_SIN_PERMISO',
                'message' => 'El RUT del certificado no tiene permisos para solicitar folios en la empresa. Revisa el enrolamiento del usuario en el SII.',
            ];
        }

        if (preg_match('/no\s+registra\s+Verificaci.{0,8}n\s+de\s+Actividades/i', $text) === 1) {
            return [
                'code' => 'VERIFICACION_ACTIVIDADES_PENDIENTE',
                'message' => 'El RUT no tiene registrada la Verificación de Actividades para este tipo de documento. Realízala en el portal del SII antes de pedir folios.',
            ];
        }

        return null;
    }

    public static function waapBlocked(int $status, string $body): bool
    {
        return $status === 403
            || str_contains($body, 'acceso restringido')
            || str_contains(mb_strtolower($body), 'recaptcha');
    }

    private static function timbrajeReason(string $text): ?string
    {
        if (preg_match('/(NO\s+(?:SE\s+)?AUTORIZA\s+TIMBRAJE[\s\S]{0,600}?)(?:\s+Si necesita mas informacion|$)/i', $text, $matches) === 1) {
            return 'SII: '.trim($matches[1]);
        }

        return null;
    }
}
