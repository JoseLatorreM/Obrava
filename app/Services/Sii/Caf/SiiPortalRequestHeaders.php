<?php

namespace App\Services\Sii\Caf;

/**
 * Construye los encabezados que el portal SII espera de un navegador real.
 */
final class SiiPortalRequestHeaders
{
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36';

    /**
     * @param  array<string, string>  $headers
     * @return list<string>
     */
    public static function build(string $baseHost, string $cookieJar, bool $isPost, array $headers): array
    {
        $defaults = [
            'User-Agent: '.self::USER_AGENT,
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'Accept-Language: es-419,es-US;q=0.9,es;q=0.8,en;q=0.7',
            'sec-ch-ua: "Chromium";v="122", "Not(A:Brand";v="24", "Google Chrome";v="122"',
            'sec-ch-ua-mobile: ?0',
            'sec-ch-ua-platform: "Windows"',
            'Sec-Fetch-Dest: document',
            'Sec-Fetch-Mode: navigate',
            'Sec-Fetch-Site: same-origin',
            'Sec-Fetch-User: ?1',
            'Upgrade-Insecure-Requests: 1',
        ];

        if ($isPost) {
            $defaults[] = 'Cache-Control: max-age=0';
            $defaults[] = "Origin: https://{$baseHost}";
        }

        if ($cookieJar !== '') {
            $defaults[] = 'Cookie: '.$cookieJar;
        }

        foreach ($headers as $name => $value) {
            $defaults[] = "{$name}: {$value}";
        }

        return $defaults;
    }
}
