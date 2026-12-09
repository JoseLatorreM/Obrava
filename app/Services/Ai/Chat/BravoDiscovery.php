<?php

namespace App\Services\Ai\Chat;

/**
 * Hechos de descubrimiento de una conversación.
 *
 * Extrae de forma determinística lo que la persona ya contó (faena, plazo,
 * volumen y norma) para que BRAVO no lo vuelva a preguntar. No usa IA: es
 * barato, explicable y no puede inventar datos.
 */
final class BravoDiscovery
{
    private const KEYS = ['faena', 'plazo', 'volumen', 'norma', 'sector'];

    private const STOPWORDS = [
        'de', 'del', 'en', 'y', 'o', 'que', 'con', 'sin', 'para', 'por',
        'la', 'el', 'los', 'las', 'un', 'una', 'su', 'mi', 'al', 'a',
    ];

    /**
     * @return array<string, string>
     */
    public static function extract(string $message): array
    {
        $text = mb_strtolower(trim($message));

        if ($text === '') {
            return [];
        }

        $facts = [];

        if (preg_match('/\b(?:para|en)\s+(?:la\s+|una\s+|mi\s+|el\s+|su\s+)?(faena|obra|planta|bodega|minera|constructora|turno|cuadrilla)\b(?:\s+([a-záéíóúñ]+))?/u', $text, $match) === 1) {
            $facts['faena'] = self::withQualifier($match[1], $match[2] ?? '');
        }

        if (preg_match('/\b(hoy|mañana|pasado mañana|esta semana|la pr[oó]xima semana|pr[oó]xima semana|fin de mes|el lunes|el martes|el mi[eé]rcoles|el jueves|el viernes|el s[aá]bado|el domingo|en \d{1,2} d[ií]as)\b/u', $text, $match) === 1) {
            $facts['plazo'] = $match[1];
        }

        if (preg_match('/\b(\d{1,5})\s*(personas|trabajadores|operarios|colaboradores|cuadrillas?|turnos?|equipos?)\b/u', $text, $match) === 1) {
            $facts['volumen'] = $match[1].' '.$match[2];
        }

        if (preg_match('/\b(nch\s?\d+(?:[.,]\d+)?|ansi\s?[a-z]?\s?\d+(?:\.\d+)?|iso\s?\d+(?::\d+)?|clase\s?[abce]\b|\d{1,3}\s?kv)\b/u', $text, $match) === 1) {
            $facts['norma'] = self::normalizeNorma($match[1]);
        }

        if (preg_match('/\b(construcci[oó]n|miner[ií]a|el[eé]ctric[oa]|industrial|alimentos?|retail|log[ií]stica|aseo|mantenci[oó]n)\b/u', $text, $match) === 1) {
            $facts['sector'] = $match[1];
        }

        return $facts;
    }

    /**
     * @param  array<string, mixed>  $known
     * @param  array<string, string>  $fresh
     * @return array<string, string>
     */
    public static function merge(array $known, array $fresh): array
    {
        $merged = [];

        foreach (self::KEYS as $key) {
            $value = $fresh[$key] ?? $known[$key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                $merged[$key] = trim($value);
            }
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $facts
     */
    public static function describe(array $facts): ?string
    {
        $parts = [];

        if (isset($facts['faena']) && is_string($facts['faena'])) {
            $parts[] = 'es para '.$facts['faena'];
        }

        if (isset($facts['plazo']) && is_string($facts['plazo'])) {
            $parts[] = 'lo necesita '.$facts['plazo'];
        }

        if (isset($facts['volumen']) && is_string($facts['volumen'])) {
            $parts[] = 'son '.$facts['volumen'];
        }

        if (isset($facts['norma']) && is_string($facts['norma'])) {
            $parts[] = 'le exigen '.$facts['norma'];
        }

        if (isset($facts['sector']) && is_string($facts['sector'])) {
            $parts[] = 'sector '.$facts['sector'];
        }

        return $parts === [] ? null : implode('; ', $parts).'.';
    }

    private static function withQualifier(string $type, string $qualifier): string
    {
        $qualifier = trim($qualifier);

        if ($qualifier === '' || in_array($qualifier, self::STOPWORDS, true)) {
            return $type;
        }

        return $type.' '.$qualifier;
    }

    private static function normalizeNorma(string $norma): string
    {
        return trim(str_replace(['nch', 'ansi', 'iso'], ['NCh', 'ANSI', 'ISO'], $norma));
    }
}
