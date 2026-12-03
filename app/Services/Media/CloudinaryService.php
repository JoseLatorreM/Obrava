<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CloudinaryService
{
    public function isConfigured(): bool
    {
        return $this->cloudName() !== ''
            && $this->apiKey() !== ''
            && $this->apiSecret() !== '';
    }

    /**
     * Sube una imagen a Cloudinary usando la API REST firmada (sin SDK externo).
     *
     * @return array{secure_url: string, public_id: string, width: int|null, height: int|null, bytes: int}
     */
    public function upload(UploadedFile|string $file, ?string $folder = null, ?string $publicId = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Cloudinary no está configurado en .env (CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET).');
        }

        $targetFolder = trim((string) ($folder ?? config('services.cloudinary.folder', 'obrava/productos')), '/');
        $timestamp = time();

        $paramsToSign = array_filter([
            'folder' => $targetFolder !== '' ? $targetFolder : null,
            'public_id' => $publicId !== null && trim($publicId) !== '' ? trim($publicId) : null,
            'timestamp' => $timestamp,
        ], static fn (mixed $v): bool => $v !== null);

        ksort($paramsToSign);

        $signatureBase = collect($paramsToSign)
            ->map(static fn (mixed $value, string $key): string => "{$key}={$value}")
            ->implode('&');

        $signature = sha1($signatureBase.$this->apiSecret());
        $endpoint = "https://api.cloudinary.com/v1_1/{$this->cloudName()}/image/upload";

        $request = Http::timeout(30);

        if ($file instanceof UploadedFile) {
            $contents = file_get_contents($file->getRealPath());
            if ($contents === false) {
                throw new RuntimeException('No se pudo leer el archivo temporal para subirlo a Cloudinary.');
            }

            $response = $request
                ->attach('file', $contents, $file->getClientOriginalName() ?: 'producto.jpg')
                ->post($endpoint, [
                    ...$paramsToSign,
                    'api_key' => $this->apiKey(),
                    'signature' => $signature,
                ]);
        } else {
            $response = $request->asForm()->post($endpoint, [
                ...$paramsToSign,
                'file' => $file,
                'api_key' => $this->apiKey(),
                'signature' => $signature,
            ]);
        }

        if (! $response->successful()) {
            $message = (string) ($response->json('error.message') ?? $response->body());
            throw new RuntimeException("Error al subir imagen a Cloudinary ({$response->status()}): {$message}");
        }

        $payload = $response->json();
        $secureUrl = (string) ($payload['secure_url'] ?? '');

        if ($secureUrl === '') {
            throw new RuntimeException('Cloudinary no devolvió una URL segura (secure_url).');
        }

        return [
            'secure_url' => $secureUrl,
            'public_id' => (string) ($payload['public_id'] ?? ''),
            'width' => isset($payload['width']) ? (int) $payload['width'] : null,
            'height' => isset($payload['height']) ? (int) $payload['height'] : null,
            'bytes' => (int) ($payload['bytes'] ?? 0),
        ];
    }

    public static function optimizeUrl(?string $url, int $width = 900): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $trimmed = trim($url);
        if (! str_contains($trimmed, 'res.cloudinary.com/') || ! str_contains($trimmed, '/image/upload/')) {
            return $trimmed;
        }

        if (str_contains($trimmed, '/image/upload/f_') || str_contains($trimmed, '/image/upload/q_')) {
            return $trimmed;
        }

        return str_replace('/image/upload/', "/image/upload/f_auto,q_auto,w_{$width}/", $trimmed);
    }

    private function cloudName(): string
    {
        return trim((string) config('services.cloudinary.cloud_name', ''));
    }

    private function apiKey(): string
    {
        return trim((string) config('services.cloudinary.api_key', ''));
    }

    private function apiSecret(): string
    {
        return trim((string) config('services.cloudinary.api_secret', ''));
    }
}
