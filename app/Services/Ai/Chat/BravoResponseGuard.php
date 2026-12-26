<?php

namespace App\Services\Ai\Chat;

use App\Settings\SiteSettings;
use App\Support\SearchText;

/**
 * Valida la salida del modelo antes de enviarla al cliente: idioma,
 * artefactos de generación, fugas de sistema y contactos inventados.
 */
final class BravoResponseGuard
{
    private const CORRUPT_PATTERNS = [
        '/\((?:parsed|raw|json|data|system|sistema|output)\)/iu',
        '/\{\s*\[\s*\?/u',
        '/\b(?:emitting|parsed|undefined|TODO|N\/A|processing)\b/i',
        '/\b(?:priced\s+at|based\s+on|according\s+to|as\s+an\s+ai)\b/i',
        '/[\x{0400}-\x{04FF}\x{4E00}-\x{9FFF}\x{3040}-\x{30FF}\x{AC00}-\x{D7AF}]/u',
    ];

    private const SYSTEM_LEAK_PATTERN = '/pol[ií]tica\s+maestra|uso\s+interno|minimax|m3\.1|system\s+prompt|prompt\s+maestro/iu';

    private const ALLOWED_EMAILS_SETTING = ['sales_email', 'contact_email'];

    public function __construct(private readonly SiteSettings $settings) {}

    public function reason(string $text, string $channel = 'web', string $context = ''): ?string
    {
        $text = trim($text);

        if ($text === '' || mb_strlen($text) < 2) {
            return 'empty';
        }

        if (mb_strlen($text) > 6000) {
            return 'too_long';
        }

        foreach (self::CORRUPT_PATTERNS as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return 'artifact';
            }
        }

        if (preg_match(self::SYSTEM_LEAK_PATTERN, $text) === 1) {
            return 'system_leak';
        }

        if (substr_count($text, '{') !== substr_count($text, '}')
            || substr_count($text, '[') !== substr_count($text, ']')) {
            return 'unbalanced';
        }

        if (! self::isSpanish($text)) {
            return 'language';
        }

        if (self::isRepetitive($text)) {
            return 'repetition';
        }

        if (self::hasUnknownContact($text, $context, $this)) {
            return 'contact';
        }

        return null;
    }

    public function isSafe(string $text, string $channel = 'web', string $context = ''): bool
    {
        return $this->reason($text, $channel, $context) === null;
    }

    private static function isSpanish(string $text): bool
    {
        $spanish = preg_match_all('/\b(el|la|los|las|de|que|para|con|una|un|por|del|al|es|son|como|tu|su|más|sin|no|sí|puedes|tienes|necesitas)\b/iu', $text) ?: 0;
        $english = preg_match_all('/\b(the|and|with|your|you|we|our|this|that|for|are|can|have|need|please|hello|from|will|would|safety)\b/i', $text) ?: 0;

        return ! ($english >= 3 && $english > $spanish);
    }

    private static function isRepetitive(string $text): bool
    {
        if (preg_match('/(\b\p{L}{3,}\b)(?:\s+\1){2,}/ui', $text) === 1) {
            return true;
        }

        $sentences = preg_split('/[.!?\n]+/u', $text) ?: [];
        $seen = [];

        foreach ($sentences as $sentence) {
            $normalized = SearchText::normalize($sentence);

            if ($normalized === '') {
                continue;
            }

            if (isset($seen[$normalized])) {
                return true;
            }

            $seen[$normalized] = true;
        }

        return false;
    }

    private static function hasUnknownContact(string $text, string $context, self $guard): bool
    {
        $allowedEmails = $guard->allowedEmails($context);

        if (preg_match_all('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text, $emailMatches) > 0) {
            foreach ($emailMatches[0] as $email) {
                if (! in_array(mb_strtolower($email), $allowedEmails, true)) {
                    return true;
                }
            }
        }

        if (preg_match_all('#https?://[^\s\)\]\}]+#iu', $text, $urlMatches) > 0) {
            foreach ($urlMatches[0] as $url) {
                if (! $guard->isAllowedUrl($url, $context)) {
                    return true;
                }
            }
        }

        if (preg_match_all('/(?:\+?56\s?)?9\s?\d{4}\s?\d{4}\b|\+56\s?2\s?\d{4}\s?\d{4}\b/u', $text, $phoneMatches) > 0) {
            $allowedPhones = $guard->allowedPhoneDigits($context);

            foreach ($phoneMatches[0] as $phone) {
                $digits = preg_replace('/\D+/', '', $phone) ?? '';

                if (! in_array($digits, $allowedPhones, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function allowedEmails(string $context): array
    {
        $emails = [];

        foreach (self::ALLOWED_EMAILS_SETTING as $field) {
            $value = trim((string) ($this->settings->{$field} ?? ''));
            if ($value !== '') {
                $emails[] = mb_strtolower($value);
            }
        }

        preg_match_all('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $context, $matches);

        foreach ($matches[0] ?? [] as $email) {
            $emails[] = mb_strtolower($email);
        }

        return array_values(array_unique($emails));
    }

    private function isAllowedUrl(string $url, string $context): bool
    {
        if (str_contains($context, $url)) {
            return true;
        }

        $host = mb_strtolower((string) parse_url($url, PHP_URL_HOST));
        $configured = mb_strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        $allowedHosts = array_filter(array_unique(array_merge(
            [$configured, 'obrava.cl', 'www.obrava.cl', 'wa.me', 'api.whatsapp.com'],
            [(string) parse_url('https://obrava.cl', PHP_URL_HOST)],
        )));

        foreach ($allowedHosts as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function allowedPhoneDigits(string $context): array
    {
        $phones = [];

        foreach (['contact_phone', 'whatsapp_number'] as $field) {
            $digits = preg_replace('/\D+/', '', (string) ($this->settings->{$field} ?? '')) ?? '';
            if ($digits !== '') {
                $phones[] = $digits;
            }
        }

        if (preg_match_all('/(?:\+?56\s?)?9\s?\d{4}\s?\d{4}\b|\+56\s?2\s?\d{4}\s?\d{4}\b/u', $context, $matches) > 0) {
            foreach ($matches[0] as $phone) {
                $digits = preg_replace('/\D+/', '', $phone) ?? '';
                if ($digits !== '') {
                    $phones[] = $digits;
                }
            }
        }

        return array_values(array_unique($phones));
    }
}
