<?php

namespace App\Services\WhatsApp;

/**
 * Filtra mensajes automáticos o ajenos al abastecimiento antes de invocar IA.
 */
final class WhatsAppScopeGuard
{
    private const AUTOMATED_PATTERN = '/\b(?:respuesta\s+autom[aá]tica|fuera\s+de\s+(?:la\s+)?oficina|no\s+estamos\s+disponibles|te\s+responderemos\s+tan\s+pronto|gracias\s+por\s+comunicarte\s+con|hemos\s+recibido\s+(?:tu|su)\s+(?:mensaje|solicitud)|en\s+este\s+momento\s+no\s+(?:estamos|podemos)\s+atender)\b/iu';

    private const OUT_OF_SCOPE_PATTERN = '/\b(?:factoring|verifactoring|servicios\s+financieros|me\s+comunico\s+con\s+usted\s+porque\s+recibimos\s+su\s+solicitud|ofrecemos\s+servicios\s+de\s+(?:marketing|publicidad|software|seguros|cr[eé]ditos|factoring))\b/iu';

    public static function isAutomatedReply(string $text): bool
    {
        return preg_match(self::AUTOMATED_PATTERN, $text) === 1;
    }

    public static function isOutOfScope(string $text): bool
    {
        return preg_match(self::OUT_OF_SCOPE_PATTERN, $text) === 1;
    }

    public static function outOfScopeReply(): string
    {
        return 'Eso no lo manejamos por acá. Si necesitas abastecimiento industrial, dime producto y cantidad y te ayudo.';
    }
}
