<?php

namespace App\Services\WhatsApp;

final class WhatsAppSignatureVerifier
{
    /**
     * OpenWA firma el cuerpo crudo con HMAC-SHA256 y lo envía como
     * "sha256=<hex>" en X-OpenWA-Signature.
     */
    public function verify(string $rawBody, ?string $signature): bool
    {
        $secret = (string) config('obrava.whatsapp.openwa.webhook_secret');
        $signature = trim((string) $signature);

        if ($secret === '' || $signature === '') {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signature);
    }
}
