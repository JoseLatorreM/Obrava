<?php

namespace App\Services\Sii\Caf;

use Derafu\Certificate\Contract\CertificateInterface;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Reutiliza la cookie de sesión del SII entre solicitudes.
 *
 * El portal limita las sesiones autenticadas por RUT. Guardar la cookie 90
 * minutos evita abrir una sesión nueva en cada solicitud y reduce el riesgo de
 * quedar bloqueado por "demasiadas sesiones abiertas".
 */
final class SiiPortalSessionStore
{
    private const TTL_MINUTES = 90;

    public function fingerprint(CertificateInterface $certificate): string
    {
        return substr(hash('sha256', $certificate->getCertificate()), 0, 16);
    }

    public function load(string $environment, string $fingerprint): ?string
    {
        $path = $this->path($environment, $fingerprint);

        try {
            if (! Storage::disk('local')->exists($path)) {
                return null;
            }

            $data = json_decode(Crypt::decryptString((string) Storage::disk('local')->get($path)), true);
        } catch (\Throwable) {
            $this->clear($environment, $fingerprint);

            return null;
        }

        if (! is_array($data) || ($data['cert_hash'] ?? null) !== $fingerprint) {
            return null;
        }

        $expiresAt = (int) ($data['expires_at'] ?? 0);

        if ($expiresAt <= now()->getTimestamp()) {
            $this->clear($environment, $fingerprint);

            return null;
        }

        $cookieJar = (string) ($data['cookie_jar'] ?? '');

        return $cookieJar !== '' ? $cookieJar : null;
    }

    public function save(string $environment, string $fingerprint, string $cookieJar): void
    {
        if (trim($cookieJar) === '') {
            return;
        }

        try {
            Storage::disk('local')->put($this->path($environment, $fingerprint), Crypt::encryptString(json_encode([
                'cert_hash' => $fingerprint,
                'cookie_jar' => $cookieJar,
                'saved_at' => now()->getTimestamp(),
                'expires_at' => now()->addMinutes(self::TTL_MINUTES)->getTimestamp(),
            ], JSON_THROW_ON_ERROR)));
        } catch (\Throwable) {
            // La caché de sesión es una optimización: no debe romper la solicitud.
        }
    }

    public function clear(string $environment, string $fingerprint): void
    {
        try {
            $path = $this->path($environment, $fingerprint);

            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        } catch (\Throwable) {
            // La caché de sesión es una optimización.
        }
    }

    private function path(string $environment, string $fingerprint): string
    {
        return "sii/sessions/{$environment}-{$fingerprint}.json";
    }
}
