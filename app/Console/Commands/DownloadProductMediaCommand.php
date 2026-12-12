<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductImage;
use App\Support\MediaUrl;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Descarga imágenes y documentos PDF de proveedores al disco público para
 * dejar de hotlinkear medios externos. Es idempotente: omite lo ya descargado.
 */
class DownloadProductMediaCommand extends Command
{
    private const MAX_IMAGE_BYTES = 10 * 1024 * 1024;

    private const MAX_DOCUMENT_BYTES = 20 * 1024 * 1024;

    private const THROTTLE_MICROSECONDS = 150_000;

    private const USER_AGENT = 'OBRAVA.CL media bot (+https://obrava.cl)';

    protected $signature = 'obrava:download-product-media
                            {--kind=all : images, documents o all}
                            {--limit=0 : Procesar N elementos por tipo (0 = todos)}
                            {--dry-run : Listar lo que se descargaría sin escribir}';

    protected $description = 'Descarga imágenes y PDFs de proveedores al dominio propio (disco public)';

    /**
     * @var array<string, array{candidates: int, downloaded: int, own: int, skipped: int, failed: int, processed: int, samples: list<array{0: string, 1: string}>, failures: list<array{0: string, 1: string}>}>
     */
    private array $stats = [];

    public function handle(): int
    {
        $kind = (string) $this->option('kind');
        $dryRun = (bool) $this->option('dry-run');
        $limit = max(0, (int) $this->option('limit'));

        if (! in_array($kind, ['all', 'images', 'documents'], true)) {
            $this->error('El parámetro --kind debe ser images, documents o all.');

            return self::FAILURE;
        }

        if (! is_dir(public_path('storage')) && ! is_link(public_path('storage'))) {
            $this->warn('Falta el enlace public/storage. Ejecuta: php artisan storage:link');
        }

        $this->stats = [
            'images' => $this->emptyStats(),
            'documents' => $this->emptyStats(),
        ];

        if (in_array($kind, ['all', 'images'], true)) {
            $this->downloadImages($dryRun, $limit);
        }

        if (in_array($kind, ['all', 'documents'], true)) {
            $this->downloadDocuments($dryRun, $limit);
        }

        $this->renderReport($dryRun);

        return self::SUCCESS;
    }

    /**
     * @return array{candidates: int, downloaded: int, own: int, skipped: int, failed: int, processed: int, samples: list<array{0: string, 1: string}>, failures: list<array{0: string, 1: string}>}
     */
    private function emptyStats(): array
    {
        return [
            'candidates' => 0,
            'downloaded' => 0,
            'own' => 0,
            'skipped' => 0,
            'failed' => 0,
            'processed' => 0,
            'samples' => [],
            'failures' => [],
        ];
    }

    private function downloadImages(bool $dryRun, int $limit): void
    {
        // Muchos productos comparten la misma foto: se descarga una vez por URL
        // y se aplica el archivo local a todas las filas que la referencian.
        $pending = ProductImage::query()
            ->whereNotNull('source_url')
            ->whereNull('path')
            ->orderBy('id')
            ->get(['id', 'product_id', 'source_url'])
            ->groupBy(fn (ProductImage $image): string => trim((string) $image->source_url));

        foreach ($pending as $url => $images) {
            if ($limit > 0 && $this->stats['images']['processed'] >= $limit) {
                break;
            }

            $linked = $images->count();
            $this->stats['images']['candidates'] += $linked;

            if (! MediaUrl::isHttp($url)) {
                $this->stats['images']['skipped'] += $linked;

                continue;
            }

            if (MediaUrl::isOwn($url)) {
                $this->stats['images']['own'] += $linked;

                continue;
            }

            // Los CSV de proveedor traen URLs truncadas (p. ej. /product):
            // se omiten para no gastar descargas que nunca serán una imagen.
            if (! $this->hasFileExtension($url)) {
                $this->stats['images']['skipped'] += $linked;

                continue;
            }

            $this->stats['images']['processed'] += $linked;

            if ($dryRun) {
                $this->addSample('images', (string) $images->first()->product_id, $url);

                continue;
            }

            try {
                $contents = $this->fetch($url, self::MAX_IMAGE_BYTES);
                $extension = $this->imageExtension($contents);
                $productIds = $images->pluck('product_id')->unique()->values()->all();
                $path = sprintf('products/%d/images/%s.%s', (int) ($productIds[0] ?? 0), sha1($contents), $extension);

                if (! Storage::disk('public')->put($path, $contents)) {
                    throw new RuntimeException('No se pudo escribir la imagen.');
                }

                ProductImage::query()->whereKey($images->pluck('id')->all())->update(['path' => $path]);
                Product::query()->whereIn('id', $productIds)->update(['has_authorized_image' => true]);

                $this->stats['images']['downloaded'] += $linked;
                $this->addSample('images', (string) ($productIds[0] ?? ''), $url);
                usleep(self::THROTTLE_MICROSECONDS);
            } catch (Throwable $exception) {
                $this->stats['images']['failed'] += $linked;
                $this->addFailure('images', $url, $exception->getMessage());
            }
        }
    }

    private function hasFileExtension(string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $base = basename($path);

        return $base !== '' && str_contains($base, '.');
    }

    private function downloadDocuments(bool $dryRun, int $limit): void
    {
        ProductAttribute::query()
            ->where('value', 'like', 'http%')
            ->orderBy('id')
            ->chunkById(100, function ($attributes) use ($dryRun, $limit): bool {
                foreach ($attributes as $attribute) {
                    if ($limit > 0 && $this->stats['documents']['processed'] >= $limit) {
                        return false;
                    }

                    $url = trim((string) $attribute->value);

                    if (! $this->looksLikePdf($url)) {
                        continue;
                    }

                    $this->stats['documents']['candidates']++;
                    $this->stats['documents']['processed']++;

                    if (MediaUrl::isOwn($url)) {
                        $this->stats['documents']['own']++;

                        continue;
                    }

                    if ($dryRun) {
                        $this->addSample('documents', (string) $attribute->product_id, $url);

                        continue;
                    }

                    try {
                        $contents = $this->fetch($url, self::MAX_DOCUMENT_BYTES);

                        if (! str_starts_with($contents, '%PDF')) {
                            throw new RuntimeException('El archivo no parece un PDF.');
                        }

                        $path = sprintf('products/%d/documents/%s.pdf', $attribute->product_id, sha1($contents));

                        if (! Storage::disk('public')->put($path, $contents)) {
                            throw new RuntimeException('No se pudo escribir el documento.');
                        }

                        ProductAttribute::query()->whereKey($attribute->id)->update([
                            'value' => Storage::disk('public')->url($path),
                        ]);

                        $this->stats['documents']['downloaded']++;
                        $this->addSample('documents', (string) $attribute->product_id, $url);
                        usleep(self::THROTTLE_MICROSECONDS);
                    } catch (Throwable $exception) {
                        $this->stats['documents']['failed']++;
                        $this->addFailure('documents', (string) $attribute->id, $exception->getMessage());
                    }
                }

                return true;
            });
    }

    private function fetch(string $url, int $maxBytes): string
    {
        $this->assertSafeUrl($url);

        $response = Http::timeout(25)
            ->withHeaders(['User-Agent' => self::USER_AGENT])
            ->get($url);

        if (! $response->successful()) {
            throw new RuntimeException('HTTP '.$response->status());
        }

        $body = $response->body();

        if ($body === '') {
            throw new RuntimeException('Respuesta vacía.');
        }

        if (strlen($body) > $maxBytes) {
            throw new RuntimeException('Archivo mayor al límite permitido.');
        }

        return $body;
    }

    private function assertSafeUrl(string $url): void
    {
        $scheme = mb_strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException('URL inválida.');
        }

        $host = mb_strtolower($host);

        if ($host === 'localhost' || str_ends_with($host, '.localhost')) {
            throw new RuntimeException('Host no permitido.');
        }

        $ip = filter_var($host, FILTER_VALIDATE_IP);

        if ($ip !== false
            && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new RuntimeException('IP privada o reservada.');
        }
    }

    private function imageExtension(string $contents): string
    {
        $info = getimagesizefromstring($contents);

        if ($info === false) {
            throw new RuntimeException('El archivo no es una imagen válida.');
        }

        return match ($info[2]) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            IMAGETYPE_GIF => 'gif',
            default => throw new RuntimeException('Formato de imagen no permitido.'),
        };
    }

    private function looksLikePdf(string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return str_ends_with(mb_strtolower($path), '.pdf');
    }

    private function addSample(string $kind, string $productId, string $url): void
    {
        if (count($this->stats[$kind]['samples']) >= 20) {
            return;
        }

        $this->stats[$kind]['samples'][] = [$productId, $url];
    }

    private function addFailure(string $kind, string $id, string $reason): void
    {
        if (count($this->stats[$kind]['failures']) >= 20) {
            return;
        }

        $this->stats[$kind]['failures'][] = [$id, $reason];
    }

    private function renderReport(bool $dryRun): void
    {
        $rows = [];

        foreach ($this->stats as $kind => $stats) {
            $rows[] = [
                $kind === 'images' ? 'Imágenes' : 'Documentos',
                (string) $stats['candidates'],
                (string) $stats['downloaded'],
                (string) $stats['own'],
                (string) $stats['skipped'],
                (string) $stats['failed'],
            ];
        }

        $this->table(['Tipo', 'Candidatos', 'Descargados', 'Ya propios', 'Omitidos', 'Fallidos'], $rows);

        foreach ($this->stats as $kind => $stats) {
            if ($stats['samples'] !== []) {
                $this->table(['Producto', 'URL'], $stats['samples']);
            }

            if ($stats['failures'] !== []) {
                $this->warn("Fallos en {$kind} (primeros 20):");
                $this->table(['Referencia', 'Motivo'], $stats['failures']);
            }
        }

        if ($dryRun) {
            $this->warn('Dry run: no se descargó ni modificó nada.');
        }
    }
}
