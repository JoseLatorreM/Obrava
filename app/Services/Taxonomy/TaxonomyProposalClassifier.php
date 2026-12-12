<?php

namespace App\Services\Taxonomy;

use App\Enums\TaxonomyProposalStatus;
use App\Models\Product;
use App\Models\SupplierImportBatch;
use App\Models\TaxonomyProposal;
use App\Services\Ai\Taxonomy\Contracts\TaxonomyInterpreter;
use App\Services\AuditLogger;
use App\Support\SearchText;
use App\Support\TaxonomyV43;
use App\Support\TaxonomyV43OfferMap;
use App\Support\TaxonomyV43RecoveryRules;

/**
 * Calcula y guarda propuestas de categoría V4.3. No aprueba ni aplica:
 * eso vive en TaxonomyProposalService y siempre requiere un humano.
 */
final class TaxonomyProposalClassifier
{
    private const NON_PRODUCT_PATTERN = '/\b(?:libro|manual de|curso|capacitacion|flete|servicio de|pendon|letrero|tarjeta)\b/';

    public function __construct(
        private readonly TaxonomyV43Matcher $matcher,
        private readonly TaxonomyCandidateFinder $finder,
        private readonly TaxonomyInterpreter $interpreter,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Calcula una propuesta sin escribirla.
     *
     * @return array{code: ?string, path: ?string, method: string, confidence: int, reason: ?string}
     */
    public function preview(Product $product, bool $useAi = true): array
    {
        $product->loadMissing(['brand:id,name', 'offers:id,product_id,category_name']);

        if ($this->isNonProduct($product->name)) {
            return $this->review('No es un producto de catálogo (libro, curso, servicio o similar).');
        }

        $categories = $this->offerCategories($product);
        $text = $this->productText($product);
        $deterministic = $this->deterministic($product, $text, $categories);

        if ($deterministic['code'] !== null) {
            return $deterministic;
        }

        if (! $useAi || ! $this->interpreter->isAvailable()) {
            return $this->review((string) $deterministic['reason']);
        }

        $candidates = $this->finder->find(
            $product->name,
            $product->brand?->name,
            $categories,
            max(1, (int) config('obrava.taxonomy_agent.candidates', 10)),
        );

        if ($candidates === []) {
            return $this->review('Sin candidatos suficientes para consultar a la IA.');
        }

        $suggestion = $this->interpreter->choose(
            $text,
            array_map(static fn (array $candidate): array => [
                'code' => $candidate['code'],
                'path' => $candidate['path'],
            ], $candidates),
            implode(' | ', $categories),
        );

        if ($suggestion === null) {
            return $this->review('La IA no entregó una sugerencia válida.');
        }

        $node = TaxonomyV43::byCode($suggestion->code);

        if ($node === null) {
            return $this->review('La IA devolvió un código inexistente.');
        }

        $minimum = max(0, min(100, (int) config('obrava.taxonomy_agent.ai_min_confidence', 65)));

        return [
            'code' => $suggestion->code,
            'path' => (string) $node['path'],
            'method' => $suggestion->confidence >= $minimum ? 'ai' : 'review',
            'confidence' => $suggestion->confidence,
            'reason' => $suggestion->reason,
        ];
    }

    public function proposeForProduct(
        Product $product,
        ?SupplierImportBatch $batch = null,
        bool $useAi = true,
        bool $force = false,
    ): TaxonomyProposal {
        $existing = TaxonomyProposal::query()->where('product_id', $product->id)->first();

        if (! $force && $existing !== null
            && in_array($existing->status, [TaxonomyProposalStatus::Rechazada, TaxonomyProposalStatus::Aplicada], true)) {
            return $existing;
        }

        $preview = $this->preview($product, $useAi);

        $proposal = TaxonomyProposal::query()->updateOrCreate(
            ['product_id' => $product->id],
            [
                'supplier_import_batch_id' => $batch?->id,
                'proposed_code' => $preview['code'],
                'proposed_path' => $preview['path'],
                'method' => $preview['method'],
                'confidence' => $preview['confidence'],
                'reason' => $preview['reason'],
                'status' => TaxonomyProposalStatus::Pendiente,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'applied_at' => null,
            ],
        );

        $this->audit->log('taxonomy.proposed', $proposal, after: [
            'product_id' => $product->id,
            'code' => $preview['code'],
            'method' => $preview['method'],
            'confidence' => $preview['confidence'],
            'model' => (string) (config('obrava.taxonomy_agent.model') ?: config('obrava.ai.minimax.model', 'MiniMax-M3.1-Flash')),
        ]);

        return $proposal;
    }

    /**
     * @return array{code: ?string, path: ?string, method: string, confidence: int, reason: ?string}
     */
    private function deterministic(Product $product, string $text, array $categories): array
    {
        $match = $this->matcher->match($text);

        if ($match !== null) {
            $node = TaxonomyV43::byCode($match['code']);

            if ($node !== null) {
                return $this->result($match['code'], (string) $node['path'], 'matcher', 85, 'Coincidencia con la Guía IA.');
            }
        }

        $rule = TaxonomyV43RecoveryRules::resolve($text, $categories);

        if ($rule !== null) {
            $node = TaxonomyV43::byCode($rule);

            if ($node !== null) {
                return $this->result($rule, (string) $node['path'], 'rule', 80, 'Regla curada de catálogo.');
            }
        }

        foreach ($categories as $category) {
            $code = TaxonomyV43OfferMap::resolve($category);

            if ($code === null) {
                continue;
            }

            $node = TaxonomyV43::byCode($code);

            if ($node !== null) {
                return $this->result($code, (string) $node['path'], 'offer', 75, 'Categoría de oferta del proveedor.');
            }
        }

        return $this->review('Sin coincidencia determinística.');
    }

    /**
     * @return array{code: string, path: string, method: string, confidence: int, reason: ?string}
     */
    private function result(string $code, string $path, string $method, int $confidence, string $reason): array
    {
        return [
            'code' => $code,
            'path' => $path,
            'method' => $method,
            'confidence' => $confidence,
            'reason' => $reason,
        ];
    }

    /**
     * @return array{code: null, path: null, method: string, confidence: int, reason: string}
     */
    private function review(string $reason): array
    {
        return [
            'code' => null,
            'path' => null,
            'method' => 'review',
            'confidence' => 0,
            'reason' => mb_substr($reason, 0, 500),
        ];
    }

    /**
     * @return list<string>
     */
    private function offerCategories(Product $product): array
    {
        return $product->offers
            ->pluck('category_name')
            ->filter()
            ->map(static fn (string $name): string => trim($name))
            ->unique()
            ->values()
            ->all();
    }

    private function productText(Product $product): string
    {
        return trim($product->name.' '.($product->brand?->name ?? ''));
    }

    private function isNonProduct(string $name): bool
    {
        return (bool) preg_match(self::NON_PRODUCT_PATTERN, SearchText::normalize($name));
    }
}
