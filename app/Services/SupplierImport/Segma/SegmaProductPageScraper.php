<?php

namespace App\Services\SupplierImport\Segma;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Http;

/**
 * Obtiene la foto y los PDFs de una página de producto de SEGMA.
 */
final class SegmaProductPageScraper
{
    private const DOCUMENTOS_GLOBALES = [
        'RENOVACION',
        'RES1210',
        'ORCATALOGO',
        'DECLARACIONRFI',
        'PROTEC2',
    ];

    /**
     * @return array{image: ?string, documents: list<string>}
     */
    public function scrape(string $url, string $sku, string $name): array
    {
        $response = Http::withHeaders([
            'User-Agent' => 'OBRAVA-CatalogBot/1.0 (+https://obrava.cl)',
            'Accept' => 'text/html,application/xhtml+xml',
            'Accept-Language' => 'es-CL,es;q=0.9',
        ])->timeout(20)->retry(2, 400)->get($url);

        if (! $response->successful()) {
            return ['image' => null, 'documents' => []];
        }

        return $this->parse((string) $response->body(), $sku, $name);
    }

    /**
     * @return array{image: ?string, documents: list<string>}
     */
    private function parse(string $html, string $sku, string $name): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);

        try {
            $document->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $xpath = new DOMXPath($document);

        return [
            'image' => $this->pickImage($xpath, $sku, $name),
            'documents' => $this->documents($xpath, $sku, $name),
        ];
    }

    private function pickImage(DOMXPath $xpath, string $sku, string $name): ?string
    {
        $candidates = [];

        foreach ($xpath->query('//*[contains(@class, "woocommerce-product-gallery")]//img') as $image) {
            if (! $image instanceof DOMElement) {
                continue;
            }

            foreach (['data-large_image', 'data-src', 'src'] as $attribute) {
                $value = trim((string) $image->getAttribute($attribute));

                if ($value !== '') {
                    $candidates[] = $this->normalizeImageUrl($value);
                }
            }
        }

        $candidates = array_values(array_unique(array_filter($candidates)));

        if ($candidates === []) {
            $meta = $xpath->query('//meta[@property="og:image"]/@content')->item(0);
            $fallback = $meta?->nodeValue;

            return is_string($fallback) && $fallback !== '' ? $fallback : null;
        }

        $skuKey = $this->normalizeKey($sku);

        foreach ($candidates as $candidate) {
            if ($skuKey !== '' && str_contains($this->normalizeKey($candidate), $skuKey)) {
                return $candidate;
            }
        }

        foreach ($candidates as $candidate) {
            foreach ($this->nameTokens($name) as $token) {
                if (str_contains($this->normalizeKey($candidate), $token)) {
                    return $candidate;
                }
            }
        }

        return $candidates[0];
    }

    /**
     * @return list<string>
     */
    private function documents(DOMXPath $xpath, string $sku, string $name): array
    {
        $pdfs = [];

        foreach ($xpath->query('//a[@href]') as $link) {
            if (! $link instanceof DOMElement) {
                continue;
            }

            $href = trim((string) $link->getAttribute('href'));

            if ($href === '' || ! $this->isPdf($href)) {
                continue;
            }

            $pdfs[] = $href;
        }

        $pdfs = array_values(array_unique($pdfs));
        $skuKey = $this->normalizeKey($sku);
        $preferred = [];
        $others = [];

        foreach ($pdfs as $pdf) {
            $key = $this->normalizeKey($pdf);

            if ($this->isGlobalDocument($key)) {
                continue;
            }

            if ($skuKey !== '' && str_contains($key, $skuKey)) {
                $preferred[] = $pdf;

                continue;
            }

            foreach ($this->nameTokens($name) as $token) {
                if (str_contains($key, $token)) {
                    $preferred[] = $pdf;

                    continue 2;
                }
            }

            $others[] = $pdf;
        }

        return array_slice(array_values(array_unique([...$preferred, ...$others])), 0, 5);
    }

    private function normalizeImageUrl(string $url): string
    {
        return (string) preg_replace('/-\d+x\d+(?=\.(?:jpe?g|png|webp)$)/i', '', $url);
    }

    private function isPdf(string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return str_ends_with(mb_strtolower($path), '.pdf');
    }

    private function isGlobalDocument(string $key): bool
    {
        foreach (self::DOCUMENTOS_GLOBALES as $global) {
            if (str_contains($key, $global)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function nameTokens(string $name): array
    {
        $tokens = preg_split('/[^A-Z0-9]+/i', mb_strtoupper($name)) ?: [];

        return array_values(array_filter(
            $tokens,
            static fn (string $token): bool => mb_strlen($token) >= 5 && ! in_array($token, ['AMORTIGUADOR', 'SEGURIDAD'], true),
        ));
    }

    private function normalizeKey(string $value): string
    {
        return (string) preg_replace('/[^A-Z0-9]+/', '', mb_strtoupper($value));
    }
}
