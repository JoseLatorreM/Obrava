<?php

namespace App\Services\Rfq;

use App\Models\Product;
use App\Models\Rfq;
use App\Services\Catalog\CatalogSearchService;
use App\Services\Catalog\Data\SearchOptions;

/**
 * Arma el contexto acotado que recibe la IA: cabecera, líneas, candidatos y
 * los ids permitidos por línea. Nunca incluye costos ni precios.
 */
final class RfqSuggestionContextBuilder
{
    public function __construct(
        private readonly CatalogSearchService $catalog,
    ) {}

    /**
     * @return array{
     *     payload: array{header: array<string, mixed>, lines: list<array<string, mixed>>},
     *     allowed: array<int, list<int>>,
     *     products: array<int, array<string, mixed>>,
     *     texts: array<int, string>
     * }
     */
    public function build(Rfq $rfq): array
    {
        $rfq->loadMissing([
            'company:id,business_name',
            'lines.matchedProduct:id,name,obrava_sku,sku,unit,category_id',
            'lines.matchedProduct.category:id,name',
        ]);

        $maxLines = max(1, (int) config('obrava.rfq_assistant.max_lines', 25));
        $maxCandidates = max(1, (int) config('obrava.rfq_assistant.candidates', 5));

        $lines = [];
        $allowed = [];
        $products = [];
        $texts = [];

        foreach ($rfq->lines->take($maxLines) as $line) {
            $candidates = [];
            $candidateLimit = $line->match_status === 'exacta'
                ? min(3, $maxCandidates)
                : $maxCandidates;
            $ranked = $this->catalog->ranked($line->original_text, new SearchOptions(
                limit: $candidateLimit,
                allowDescriptionFallback: false,
                minScore: 30,
                requireNameOrSku: false,
            ));

            foreach ($ranked as $row) {
                $payload = $this->productPayload($row['product']);
                $candidates[$payload['id']] = $payload;
                $products[$payload['id']] = $payload;
            }

            if ($line->matchedProduct !== null) {
                $payload = $this->productPayload($line->matchedProduct);
                $candidates[$payload['id']] = $payload;
                $products[$payload['id']] = $payload;
            }

            $allowed[$line->id] = array_keys($candidates);
            $texts[$line->id] = (string) $line->original_text;

            $lines[] = [
                'line_id' => $line->id,
                'requested' => $line->original_text,
                'quantity' => $line->quantity,
                'unit' => $line->unit,
                'match_status' => $line->match_status,
                'missing_fields' => $line->missing_fields ?? [],
                'candidates' => array_values($candidates),
            ];
        }

        return [
            'payload' => [
                'header' => [
                    'folio' => $rfq->folio,
                    'company' => $rfq->company?->business_name,
                    'contact' => $rfq->contact_name,
                    'title' => $rfq->title,
                    'delivery_region' => $rfq->delivery_region,
                    'delivery_commune' => $rfq->delivery_commune,
                    'required_date' => $rfq->required_date?->format('Y-m-d'),
                    'status' => $rfq->status?->value,
                    'raw_text' => mb_substr((string) $rfq->raw_text, 0, 2000),
                ],
                'lines' => $lines,
            ],
            'allowed' => $allowed,
            'products' => $products,
            'texts' => $texts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function productPayload(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->obrava_sku ?: $product->sku,
            'unit' => $product->unit,
            'category' => $product->category?->name,
        ];
    }
}
