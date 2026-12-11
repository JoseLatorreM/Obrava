<?php

namespace App\Services\Analytics;

use App\Models\AnalyticsEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Registra eventos de analítica propia sin depender de GTM ni de cookies de
 * terceros. Nunca interrumpe el flujo del usuario: si algo falla, solo deja
 * una advertencia en el log.
 */
final class AnalyticsRecorder
{
    private const MAX_PROPERTIES = 20;

    private const MAX_STRING_LENGTH = 500;

    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(
        string $event,
        array $properties = [],
        ?Request $request = null,
        ?int $companyId = null,
        ?string $dedupeKey = null,
        int $dedupeSeconds = 0,
    ): void {
        if (! config('obrava.analytics.enabled', true)) {
            return;
        }

        try {
            $request ??= request();
            $sessionId = $request->hasSession() ? $request->session()->getId() : null;

            if ($dedupeKey !== null && $dedupeSeconds > 0) {
                $cacheKey = 'analytics:'.$event.':'.sha1(($sessionId ?? 'anon').'|'.$dedupeKey);

                if (! Cache::add($cacheKey, true, $dedupeSeconds)) {
                    return;
                }
            }

            AnalyticsEvent::create([
                'event' => $event,
                'properties' => $this->sanitize($properties),
                'session_id' => $sessionId,
                'user_id' => $request->user()?->id,
                'company_id' => $companyId
                    ?? $request->attributes->get('activeCompany')?->id
                    ?? $request->user()?->activeCompany()?->id,
                'path' => '/'.ltrim($request->path(), '/'),
                'referrer' => $this->cleanReferrer($request->headers->get('referer')),
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('No se pudo registrar el evento de analítica.', [
                'event' => $event,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function cleanReferrer(?string $referrer): ?string
    {
        if ($referrer === null || trim($referrer) === '') {
            return null;
        }

        $parts = parse_url($referrer);

        if ($parts === false || ! isset($parts['host'])) {
            return null;
        }

        $clean = ($parts['scheme'] ?? 'https').'://'.$parts['host'].($parts['path'] ?? '/');

        return mb_substr($clean, 0, 500);
    }

    /**
     * Solo se guardan escalares; se descartan objetos anidados y valores
     * demasiado largos para no acumular datos personales por accidente.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, scalar|null>
     */
    private function sanitize(array $properties): array
    {
        $clean = [];

        foreach (array_slice($properties, 0, self::MAX_PROPERTIES, true) as $key => $value) {
            if (! is_string($key)) {
                continue;
            }

            if ($value === null || is_bool($value) || is_int($value) || is_float($value)) {
                $clean[$key] = $value;
            } elseif (is_string($value)) {
                $clean[$key] = mb_substr($value, 0, self::MAX_STRING_LENGTH);
            }
        }

        return $clean;
    }
}
