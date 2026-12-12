<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Catalog\ProductImageSearch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Busca imágenes en la web para productos sin foto y asigna solo candidatos
 * sobre el umbral de confianza. Descarga el archivo al disco público: la web
 * nunca hotlinkea medios de terceros.
 */
class FindProductImagesCommand extends Command
{
    private const MAX_IMAGE_BYTES = 10 * 1024 * 1024;

    private const THROTTLE_MICROSECONDS = 1_200_000;

    private const USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0 Safari/537.36';

    protected $signature = 'obrava:find-product-images
                            {--limit=20 : Productos a procesar (0 = todos)}
                            {--product= : Procesar solo este ID}
                            {--after-id=0 : Procesar solo IDs mayores a este}
                            {--min-score=55 : Puntaje mínimo de confianza (0-100)}
                            {--dry-run : Buscar y reportar sin descargar ni escribir}';

    protected $description = 'Busca imágenes web para productos sin foto y asigna las de alta confianza';

    public function handle(ProductImageSearch $search): int
    {
        $limit = max(0, (int) $this->option('limit'));
        $minScore = min(100, max(1, (int) $this->option('min-score')));
        $dryRun = (bool) $this->option('dry-run');
        $productId = (int) $this->option('product');
        $afterId = max(0, (int) $this->option('after-id'));

        $query = Product::query()
            ->where('is_active', true)
            ->with(['brand', 'images', 'offers.supplier'])
            ->whereDoesntHave('images', fn ($images) => $images->where(function ($visible): void {
                $visible->whereNotNull('path')
                    ->orWhere('source_url', 'like', 'https://obrava.cl/%')
                    ->orWhere('source_url', 'like', 'https://res.cloudinary.com/%');
            }))
            ->orderBy('id');

        if ($productId > 0) {
            $query->whereKey($productId);
        }

        if ($afterId > 0) {
            $query->where('id', '>', $afterId);
        }

        if ($limit > 0) {
            $query->limit($limit);
        }

        $products = $query->get();

        if ($products->isEmpty()) {
            $this->info('No hay productos pendientes con esos filtros.');

            return self::SUCCESS;
        }

        $reportPath = storage_path('app/image-search-'.now()->format('Ymd-His').'.csv');
        $report = fopen($reportPath, 'wb');

        if ($report === false) {
            $this->error('No se pudo crear el reporte en '.$reportPath);

            return self::FAILURE;
        }

        fputcsv($report, ['ID', 'SKU', 'Producto', 'Marca', 'MPN', 'Score', 'Estado', 'Imagen', 'Origen', 'Titulo'], ',', '"', '');

        $processed = 0;
        $assigned = 0;
        $notFound = 0;
        $failed = 0;
        $blocked = false;

        foreach ($products as $product) {
            $processed++;
            $this->line("Buscando: {$product->name}");

            $result = $search->candidates($product);
            usleep(self::THROTTLE_MICROSECONDS);

            if ($result['blocked']) {
                $blocked = true;
                $this->warn($result['message'] ?? 'La búsqueda se detuvo. Revisa la configuración de SerpAPI.');
                break;
            }

            $top = null;
            $hasMpn = trim((string) ($product->mpn ?? '')) !== '';

            foreach ($result['items'] as $candidate) {
                $coverage = (int) ($candidate['coverage'] ?? 0);

                $trusted = $candidate['mpn_match']
                    || (! $hasMpn && (
                        $candidate['score'] >= $minScore
                        || ($coverage >= 100 && (($candidate['brand_match'] ?? false) || ($candidate['core_match'] ?? false)))
                    ))
                    || ($hasMpn && $candidate['score'] >= 70)
                    || ($hasMpn && ($candidate['brand_domain'] ?? false) && $coverage >= 100);

                if ($trusted) {
                    $top = $candidate;
                    break;
                }
            }

            if ($top === null) {
                $notFound++;
                $this->writeReportRow($report, $product, $result['items'][0] ?? null, 'sin_candidato_confiable');
                $this->line('  Sin candidato sobre '.$minScore.' puntos.');
                continue;
            }

            if ($this->imageAlreadyAssigned($product, $top['image'])) {
                $notFound++;
                $this->writeReportRow($report, $product, $top, 'imagen_duplicada');
                $this->line('  La imagen ya está asignada a otro producto; se omite.');
                continue;
            }

            if ($dryRun) {
                $this->writeReportRow($report, $product, $top, 'candidato');
                $this->line("  {$top['score']} · {$top['title']}");
                $this->line("  {$top['image']}");
                continue;
            }

            try {
                $path = $this->download($product, $top['image']);
                $this->attach($product, $path, $top['image']);
                $assigned++;
                $this->writeReportRow($report, $product, $top, 'asignada');
                $this->info("  Asignada ({$top['score']}): {$path}");
                usleep(150_000);
            } catch (Throwable $exception) {
                $failed++;
                $this->writeReportRow($report, $product, $top, 'error: '.$exception->getMessage());
                $this->warn('  Falló: '.$exception->getMessage());
            }
        }

        fclose($report);

        $this->newLine();
        $this->table(['Procesados', 'Asignadas', 'Sin candidato', 'Fallidas', 'Bloqueado'], [
            [(string) $processed, (string) $assigned, (string) $notFound, (string) $failed, $blocked ? 'sí' : 'no'],
        ]);
        $this->info('Reporte: '.$reportPath);

        return self::SUCCESS;
    }

    /**
     * @param  resource  $report
     * @param  array{image: string, page: string, title: string, score: int}|null  $candidate
     */
    private function writeReportRow($report, Product $product, ?array $candidate, string $status): void
    {
        fputcsv($report, [
            $product->id,
            $product->obrava_sku ?: $product->sku,
            $product->name,
            $product->brand?->name,
            $product->mpn,
            $candidate['score'] ?? '',
            $status,
            $candidate['image'] ?? '',
            $candidate['page'] ?? '',
            $candidate['title'] ?? '',
        ], ',', '"', '');
    }

    private function imageAlreadyAssigned(Product $product, string $url): bool
    {
        return ProductImage::query()
            ->where('source_url', $url)
            ->where('product_id', '!=', $product->id)
            ->exists();
    }

    private function attach(Product $product, string $path, string $sourceUrl): void
    {
        $image = $product->images()->first();

        if ($image !== null) {
            $image->update(['source_url' => $sourceUrl, 'path' => $path]);
        } else {
            $product->images()->create([
                'source_url' => $sourceUrl,
                'path' => $path,
                'sort_order' => 0,
            ]);
        }

        $product->update(['has_authorized_image' => true]);
    }

    private function download(Product $product, string $url): string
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

        if (strlen($body) > self::MAX_IMAGE_BYTES) {
            throw new RuntimeException('Imagen mayor al límite permitido.');
        }

        $info = getimagesizefromstring($body);

        if ($info === false) {
            throw new RuntimeException('El archivo no es una imagen válida.');
        }

        $extension = match ($info[2]) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            IMAGETYPE_GIF => 'gif',
            default => throw new RuntimeException('Formato de imagen no permitido.'),
        };

        $path = sprintf('products/%d/images/%s.%s', $product->id, sha1($body), $extension);

        if (! Storage::disk('public')->put($path, $body)) {
            throw new RuntimeException('No se pudo escribir la imagen.');
        }

        return $path;
    }

    private function assertSafeUrl(string $url): void
    {
        $scheme = mb_strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException('URL de imagen inválida.');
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
}
