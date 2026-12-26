<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\AuditLogger;
use App\Support\CatalogTextSanitizer;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class CleanProductDescriptionsCommand extends Command
{
    protected $signature = 'obrava:clean-product-descriptions
                            {--dry-run : Simula sin escribir cambios}
                            {--apply : Aplica los cambios en la base}
                            {--chunk=200 : Tamaño del lote}';

    protected $description = 'Limpia CSS, HTML, entidades y mojibake en descripciones de productos';

    public function handle(AuditLogger $audit): int
    {
        $apply = (bool) $this->option('apply');
        $chunk = max(50, min(1000, (int) $this->option('chunk')));

        $query = Product::query()
            ->where(function (Builder $builder): void {
                $builder->whereNotNull('description')
                    ->orWhereNotNull('short_description')
                    ->orWhereNotNull('name');
            })
            ->orderBy('id');

        $stats = [
            'scanned' => 0,
            'changed' => 0,
            'description_changed' => 0,
            'short_changed' => 0,
            'name_changed' => 0,
            'short_backfilled' => 0,
            'css_detected' => 0,
            'entities_detected' => 0,
            'mojibake_detected' => 0,
            'empty_description' => 0,
            'sds_long' => 0,
        ];
        $samples = [];

        $query->chunkById($chunk, function ($products) use ($apply, &$stats, &$samples): void {
            foreach ($products as $product) {
                $stats['scanned']++;

                $originalDescription = $product->description;
                $originalShort = $product->short_description;
                $originalName = $product->name;
                $newName = CatalogTextSanitizer::cleanName($originalName);

                if ($this->looksLikeCss((string) $originalDescription) || $this->looksLikeCss((string) $originalShort)) {
                    $stats['css_detected']++;
                }
                if (preg_match('/&(?:[a-zA-Z]+|#\d+|#x[0-9a-f]+);/u', (string) $originalDescription) === 1
                    || preg_match('/&(?:[a-zA-Z]+|#\d+|#x[0-9a-f]+);/u', (string) $originalShort) === 1) {
                    $stats['entities_detected']++;
                }
                if (preg_match('/Ã.|Â.|â€|â[ºª]/u', (string) $originalDescription) === 1
                    || preg_match('/Ã.|Â.|â€|â[ºª]/u', (string) $originalShort) === 1) {
                    $stats['mojibake_detected']++;
                }

                $newDescription = CatalogTextSanitizer::clean($originalDescription);
                $newShort = CatalogTextSanitizer::short($originalShort, 500);

                if ($newShort === null && $newDescription !== null) {
                    $newShort = CatalogTextSanitizer::short($newDescription, 500);

                    if ($newShort !== null) {
                        $stats['short_backfilled']++;
                    }
                }

                $descriptionChanged = $newDescription !== $originalDescription;
                $shortChanged = $newShort !== $originalShort;
                $nameChanged = $newName !== $originalName;

                if (! $descriptionChanged && ! $shortChanged && ! $nameChanged) {
                    continue;
                }

                $stats['changed']++;
                if ($descriptionChanged) {
                    $stats['description_changed']++;
                }
                if ($shortChanged) {
                    $stats['short_changed']++;
                }
                if ($nameChanged) {
                    $stats['name_changed']++;
                }
                if ($newDescription === null && trim((string) $originalDescription) !== '') {
                    $stats['empty_description']++;
                }
                if ($newDescription !== null && stripos($newDescription, 'HOJA DE DATOS DE SEGURIDAD') !== false) {
                    $stats['sds_long']++;
                }

                if (count($samples) < 5) {
                    $samples[] = [
                        'id' => $product->id,
                        'name' => $newName,
                        'before' => mb_substr(trim((string) $originalDescription), 0, 100),
                        'after' => mb_substr(trim((string) $newDescription), 0, 100),
                    ];
                }

                if ($apply) {
                    $updates = [];
                    if ($descriptionChanged) {
                        $updates['description'] = $newDescription;
                    }
                    if ($shortChanged) {
                        $updates['short_description'] = $newShort;
                    }
                    if ($nameChanged) {
                        $updates['name'] = $newName;
                    }
                    if ($updates !== []) {
                        $product->forceFill($updates)->saveQuietly();
                    }
                }
            }
        });

        $this->table(['Métrica', 'Cantidad'], [
            ['Revisados', $stats['scanned']],
            ['Modificados', $stats['changed']],
            ['Description', $stats['description_changed']],
            ['Short description', $stats['short_changed']],
            ['Nombre', $stats['name_changed']],
            ['Short completada', $stats['short_backfilled']],
            ['CSS detectado', $stats['css_detected']],
            ['Entidades detectadas', $stats['entities_detected']],
            ['Mojibake detectado', $stats['mojibake_detected']],
            ['Descripción vacía', $stats['empty_description']],
            ['SDS detectadas', $stats['sds_long']],
        ]);

        if ($samples !== []) {
            $this->line('Muestra:');
            foreach ($samples as $sample) {
                $this->line("#{$sample['id']} {$sample['name']} | antes: {$sample['before']} | después: {$sample['after']}");
            }
        }

        if (! $apply) {
            $this->info('Dry run: no se escribió ningún cambio. Usa --apply para aplicar.');
        } else {
            $this->info('Cambios aplicados.');
            $audit->log(
                eventType: 'catalog.descriptions_cleaned',
                after: $stats,
                reason: 'Limpieza de descripciones de catálogo (CSS/HTML/mojibake).',
            );
        }

        return self::SUCCESS;
    }

    private function looksLikeCss(string $text): bool
    {
        if ($text === '') {
            return false;
        }

        return str_contains($text, '{') && (
            preg_match('/[.#]?[a-z][\w-]*\s*\{/i', $text) === 1
            || preg_match('/(?:^|\n)\s*(?:\.|#|@?media|input\[)[^{}\n]*\{/i', $text) === 1
            || preg_match('/\b(?:color|font-family|margin|padding|border|display)\s*:/i', $text) === 1
            || str_contains($text, '@media')
        );
    }
}
