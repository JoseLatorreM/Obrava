<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Aplica la propuesta de recuperación V4.3 sobre `products.category_id`.
 *
 * Solo escribe filas aprobadas (`offer_category` y `product_guide`). Los casos
 * `review` se omiten salvo que se pida explícitamente con `--include-review`.
 * Nunca toca slug, título ni otros campos del producto.
 */
class ApplyV43ProposalCommand extends Command
{
    protected $signature = 'obrava:apply-v43-proposal
                            {--apply : Escribe los cambios (por defecto solo simula)}
                            {--file= : Ruta del CSV de propuesta}
                            {--only= : IDs de producto separados por coma}
                            {--include-review : Incluye filas review con target_code válido}
                            {--limit=0 : Procesa solo N filas}';

    protected $description = 'Aplica la propuesta V4.3 a los productos en cuarentena';

    private const DEFAULT_FILE = 'storage/imports/v43-recovery/quarantine-proposed.csv';

    public function handle(): int
    {
        $path = $this->resolveFile();

        if (! is_file($path)) {
            $this->error("No se encontró el CSV: {$path}");

            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');
        $includeReview = (bool) $this->option('include-review');
        $only = $this->parseOnly();
        $limit = max(0, (int) $this->option('limit'));

        [$candidates, $stats] = $this->readProposal($path, $includeReview, $only, $limit);
        [$pending, $stats] = $this->filterQuarantine($candidates, $stats);

        if ($apply && $pending !== []) {
            $this->writeChanges($pending);
        }

        $stats['mode'] = $apply ? 'aplicado' : 'simulación';
        $stats['applicable'] = count($pending);

        $this->renderReport($path, $stats);

        if (! $apply) {
            $this->warn('Simulación: no se escribió nada. Ejecuta con --apply para aplicar las filas aprobadas.');
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<int>  $only
     * @return array{0: array<int, array{category_id: int, code: string}>, 1: array<string, int>}
     */
    private function readProposal(string $path, bool $includeReview, array $only, int $limit): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return [[], [
                'rows' => 0,
                'candidates' => 0,
                'review' => 0,
                'invalid' => 0,
                'filtered' => 0,
                'duplicates' => 0,
            ]];
        }

        $header = fgetcsv($handle, 0, ',', '"', '');
        $header = is_array($header) ? $header : [];

        $taxonomy = Category::query()
            ->whereNotNull('taxonomy_code')
            ->pluck('id', 'taxonomy_code')
            ->all();

        $stats = [
            'rows' => 0,
            'candidates' => 0,
            'review' => 0,
            'invalid' => 0,
            'filtered' => 0,
            'duplicates' => 0,
        ];
        $candidates = [];

        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if ($limit > 0 && $stats['rows'] >= $limit) {
                break;
            }

            $stats['rows']++;
            $data = $this->combineRow($header, $row);

            if ($data === null) {
                $stats['invalid']++;

                continue;
            }

            $productId = (int) ($data['product_id'] ?? 0);

            if ($productId <= 0) {
                $stats['invalid']++;

                continue;
            }

            if ($only !== [] && ! in_array($productId, $only, true)) {
                $stats['filtered']++;

                continue;
            }

            $method = (string) ($data['method'] ?? '');
            $code = trim((string) ($data['target_code'] ?? ''));

            if ($method === 'review' && ! $includeReview) {
                $stats['review']++;

                continue;
            }

            if ($code === '' || ! isset($taxonomy[$code])) {
                $stats['invalid']++;

                continue;
            }

            if (isset($candidates[$productId])) {
                $stats['duplicates']++;

                continue;
            }

            $candidates[$productId] = ['category_id' => (int) $taxonomy[$code], 'code' => $code];
            $stats['candidates']++;
        }

        fclose($handle);

        return [$candidates, $stats];
    }

    /**
     * @param  array<int, array{category_id: int, code: string}>  $candidates
     * @param  array<string, int>  $stats
     * @return array{0: array<int, int>, 1: array<string, int>}
     */
    private function filterQuarantine(array $candidates, array $stats): array
    {
        $stats['missing'] = 0;
        $stats['classified'] = 0;

        if ($candidates === []) {
            return [[], $stats];
        }

        $legacyIds = array_flip(
            Category::query()
                ->whereNull('taxonomy_code')
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all(),
        );

        $current = Product::query()
            ->whereIn('id', array_keys($candidates))
            ->pluck('category_id', 'id')
            ->all();

        $pending = [];

        foreach ($candidates as $productId => $candidate) {
            if (! array_key_exists($productId, $current)) {
                $stats['missing']++;

                continue;
            }

            $currentCategory = $current[$productId];

            if ($currentCategory !== null && ! isset($legacyIds[(int) $currentCategory])) {
                $stats['classified']++;

                continue;
            }

            $pending[$productId] = $candidate['category_id'];
        }

        return [$pending, $stats];
    }

    /**
     * @param  array<int, int>  $pending
     */
    private function writeChanges(array $pending): void
    {
        foreach (array_chunk($pending, 500, true) as $chunk) {
            DB::transaction(function () use ($chunk): void {
                foreach ($chunk as $productId => $categoryId) {
                    Product::query()
                        ->whereKey($productId)
                        ->update(['category_id' => $categoryId]);
                }
            });
        }
    }

    /**
     * @param  array<string, int>  $stats
     */
    private function renderReport(string $path, array $stats): void
    {
        $this->table(['Métrica', 'Valor'], [
            ['CSV', $path],
            ['Filas leídas', (string) $stats['rows']],
            ['Candidatas', (string) $stats['candidates']],
            ['Aplicables ahora', (string) $stats['applicable']],
            ['Review omitidas', (string) $stats['review']],
            ['Ya clasificadas', (string) $stats['classified']],
            ['Productos inexistentes', (string) $stats['missing']],
            ['Código inválido', (string) $stats['invalid']],
            ['Filtradas por --only', (string) $stats['filtered']],
            ['Duplicadas en el CSV', (string) $stats['duplicates']],
            ['Modo', $stats['mode']],
        ]);
    }

    /**
     * @param  list<string>  $header
     * @param  list<string|null>  $row
     * @return array<string, string>|null
     */
    private function combineRow(array $header, array $row): ?array
    {
        if (count($header) === 0 || count($header) !== count($row)) {
            return null;
        }

        $data = array_combine($header, $row);

        return $data === false ? null : $data;
    }

    /**
     * @return list<int>
     */
    private function parseOnly(): array
    {
        $value = trim((string) $this->option('only'));

        if ($value === '') {
            return [];
        }

        $ids = array_filter(
            array_map(static fn (string $id): int => (int) trim($id), explode(',', $value)),
            static fn (int $id): bool => $id > 0,
        );

        return array_values(array_unique($ids));
    }

    private function resolveFile(): string
    {
        $path = (string) ($this->option('file') ?: self::DEFAULT_FILE);

        return str_starts_with($path, '/') ? $path : base_path($path);
    }
}
