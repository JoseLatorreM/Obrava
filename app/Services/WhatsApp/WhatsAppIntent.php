<?php

namespace App\Services\WhatsApp;

use App\Support\Rut;

/**
 * Detección determinística de intenciones en WhatsApp.
 *
 * El flujo comercial (registro y requerimientos) nunca depende del modelo:
 * la IA solo orienta cuando no hay una intención reconocida.
 */
final class WhatsAppIntent
{
    public static function isCancel(string $text): bool
    {
        return preg_match('/^\s*(cancelar|cancela|salir|terminar|abortar|reiniciar|empezar de nuevo)\b/iu', $text) === 1;
    }

    public static function isAffirmative(string $text): bool
    {
        return preg_match('/^\s*(s[ií]|confirmo|confirmar|dale|ok|okay|listo|correcto|de acuerdo|claro|por favor)\b/iu', $text) === 1;
    }

    public static function isNegative(string $text): bool
    {
        return preg_match('/^\s*(no|cancela|cancelar|olv[ií]dalo|d[eé]jalo|nada|todav[ií]a no)\b/iu', $text) === 1;
    }

    public static function wantsRegistration(string $text): bool
    {
        return preg_match('/(registrar|registro (de )?empresa|no (estoy|estamos) registrad|crear (una )?cuenta|crear empresa|inscribir|dar de alta|abrir cuenta)/iu', $text) === 1;
    }

    public static function wantsQuote(string $text): bool
    {
        return preg_match('/(cotiz|presupuesto|solicitud de compra)/iu', $text) === 1;
    }

    /**
     * El usuario está consultando o pide explícitamente no cotizar todavía.
     */
    public static function declinesQuote(string $text): bool
    {
        return preg_match(
            '/(no (quiero|necesito|deseo|me hagas|hagas) (una )?cotiz|a[uú]n no|todav[ií]a no|solo (estoy )?(consultando|mirando|viendo|revisando)|solo (quiero )?(consultar|ver|mirar|precios|productos)|no (me )?cotices|espera|despu[eé]s te digo|estoy (solo )?consultando)/iu',
            $text,
        ) === 1;
    }

    public static function wantsHuman(string $text): bool
    {
        return preg_match('/(hablar con|persona|ejecutivo|vendedor|humano|asesor|contacto)/iu', $text) === 1;
    }

    public static function wantsCompanyCheck(string $text): bool
    {
        return preg_match('/((estoy|estamos|somos) registrad|soy cliente|mi empresa|mi cuenta|mi rut|consultar (el )?rut|revisar (el )?rut)/iu', $text) === 1;
    }

    /**
     * Un listado se reconoce por líneas que empiezan con cantidad o por
     * cantidades seguidas de una unidad conocida.
     */
    public static function looksLikeRequirementList(string $text): bool
    {
        if (preg_match('/^\s*\d{1,4}\s+\p{L}/mu', $text) === 1) {
            return true;
        }

        return preg_match('/\d{1,4}\s*(x|unidades?|u\.?|cajas?|pares?|rollos?|kits?|metros?|mts?|litros?|galones?|sacos?)\b/iu', $text) === 1;
    }

    public static function extractRut(string $text): ?string
    {
        if (preg_match('/(\d{1,2}(?:\.?\d{3}){2}-?[\dkK])/u', $text, $matches) !== 1) {
            return null;
        }

        return Rut::isValid($matches[1]) ? Rut::format($matches[1]) : null;
    }
}
