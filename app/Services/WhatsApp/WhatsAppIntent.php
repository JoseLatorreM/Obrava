<?php

namespace App\Services\WhatsApp;

use App\Support\ProductRequestText;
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

    public static function declinesRegistration(string $text): bool
    {
        return preg_match(
            '/\b(?:no\s+(?:me\s+)?(?:quiero|necesito|deseo|interesa)\s+registr\w*|'
            .'no\s+registr\w*|sin\s+registr\w*|no\s+(?:quiero\s+)?crear\s+cuenta)/iu',
            $text,
        ) === 1;
    }

    public static function wantsRegistration(string $text): bool
    {
        if (self::declinesRegistration($text)) {
            return false;
        }

        return preg_match(
            '/\b(?:registrar(?:me|se)?|registro\s+(?:de\s+)?empresa|no\s+(?:estoy|estamos)\s+registrad[oa]s?|crear\s+(?:una\s+)?cuenta|crear\s+empresa|inscribir(?:me)?|dar\s+de\s+alta|abrir\s+cuenta)\b/iu',
            $text,
        ) === 1;
    }

    public static function wantsQuote(string $text): bool
    {
        if (self::declinesQuote($text)) {
            return false;
        }

        if (preg_match('/^\s*(?:cotiza|cot[ií]zame|cotizar)\b/iu', $text) === 1) {
            return true;
        }

        if (preg_match('/\b(?:quiero|necesito|deseo|puedes|podr[ií]as|hazme|haz|prepara|prep[aá]rame|genera|gen[eé]rame|env[ií]a|env[ií]ame|arma|[aá]rmame|solicito|solicitar)\b/iu', $text) !== 1) {
            return false;
        }

        return preg_match('/\b(?:cotiza|cotizar|cot[ií]zame|cotizaci[oó]n)\b/iu', $text) === 1;
    }

    public static function wantsQuotePdf(string $text): bool
    {
        if (preg_match('/\b(?:pdf|documento|archivo)\b/iu', $text) !== 1) {
            return false;
        }

        if (preg_match('/^\s*(?:el\s+|la\s+)?(?:pdf|documento)\s*(?:por\s+favor|porfa)?\s*[.!?]*\s*$/iu', trim($text)) === 1) {
            return true;
        }

        if (preg_match('/\b(?:enviar|adjuntar|subir|cargar)\s+(?:un\s+|mi\s+|el\s+|la\s+)?(?:pdf|archivo|documento|planilla)\b/iu', $text) === 1
            && preg_match('/\b(?:m[aá]ndame|env[ií]ame|p[aá]same|dame)\b/iu', $text) !== 1) {
            return false;
        }

        return preg_match(
            '/\bcotiz\w*\b.{0,40}\b(?:pdf|documento)\b|'
            .'\b(?:pdf|documento)\b.{0,40}\bcotiz\w*\b|'
            .'\b(?:quiero|necesito|m[aá]ndame|mandame|env[ií]ame|enviame|p[aá]same|pasame|dame|descargar|adjunt[oa])\b.{0,30}\b(?:pdf|documento)\b/iu',
            $text,
        ) === 1;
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
     * Un listado se reconoce por productos reales acompañados de cantidad,
     * SKU o varias líneas. Una cantidad o medida suelta no basta.
     */
    public static function looksLikeRequirementList(string $text): bool
    {
        $text = trim($text);

        if ($text === '' || self::declinesQuote($text) || self::declinesRegistration($text)) {
            return false;
        }

        if (preg_match('/\b[A-Z]{2,8}-\d{2,8}\b/u', $text) === 1) {
            return true;
        }

        if (! ProductRequestText::hasProductTokens($text)) {
            return false;
        }

        $lines = array_values(array_filter(
            array_map('trim', preg_split('/\R/u', $text) ?: []),
            static fn (string $line): bool => $line !== '',
        ));

        if (count($lines) >= 2) {
            $productLines = array_filter($lines, static fn (string $line): bool => ProductRequestText::hasProductTokens($line));

            return $productLines !== [] && preg_match('/\d/', $text) === 1;
        }

        if (preg_match('/^\s*\d{1,5}(?:[.,]\d+)?\s*(?:x\s*)?(?:unidades?|u\.?|pares?|cajas?|packs?|sacos?|rollos?|kits?|baldes?|juegos?)?\s+(.+)$/iu', $text, $matches) === 1) {
            return ProductRequestText::hasProductTokens((string) $matches[1]);
        }

        $segments = preg_split('/,\s*(?=\d)|\s+y\s+(?=\d)/iu', $text) ?: [];

        if (count($segments) >= 2) {
            $withProduct = array_filter($segments, static fn (string $segment): bool => ProductRequestText::hasProductTokens($segment));

            return count($withProduct) >= 2;
        }

        return false;
    }

    public static function looksLikeQuestion(string $text): bool
    {
        $clean = trim($text);

        if ($clean === '') {
            return false;
        }

        if (str_contains($clean, '?') || str_contains($clean, '¿')) {
            return true;
        }

        return preg_match('/^(?:hola[,\s]+|buenas[,\s]+|buenos\s+d[ií]as?[,\s]+|por\s+favor[,\s]+)?(?:donde|dónde|como|cómo|que|qué|cuando|cuándo|cual|cuál|cuanto|cuánto|por que|por qué|pueden|tienen|hacen|venden|atienden|horario|ubicacion|ubicación)\b/iu', $clean) === 1;
    }

    public static function extractRut(string $text): ?string
    {
        if (preg_match('/(\d{1,2}(?:\.?\d{3}){2}-?[\dkK])/u', $text, $matches) !== 1) {
            return null;
        }

        return Rut::isValid($matches[1]) ? Rut::format($matches[1]) : null;
    }
}
