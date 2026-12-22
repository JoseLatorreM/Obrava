<?php

namespace App\Services\Catalog;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Selecciona los productos prioritarios para limpieza de título:
 * 1. destacados activos;
 * 2. productos ya referenciados en líneas RFQ;
 * 3. mayor engagement público (vistas y clics en cotizar).
 */
final class PriorityProductSelector
{
    /**
     * @return array{ids: list<int>, featured: int, rfq: int, engaged: int}
     */
    public function select(int $limit = 300): array
    {
        $limit = max(1, $limit);

        $activeProducts = Product::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'obrava_sku', 'sku', 'is_featured']);

        $featured = $activeProducts
            ->where('is_featured', true)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        $rfq = DB::table('rfq_lines')
            ->whereNotNull('matched_product_id')
            ->distinct()
            ->pluck('matched_product_id')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        $scores = $this->engagementScores();

        $engaged = $activeProducts
            ->map(fn (Product $product): array => [
                'id' => (int) $product->id,
                'score' => $scores[trim((string) $product->obrava_sku)]
                    ?? $scores[trim((string) $product->sku)]
                    ?? 0,
            ])
            ->filter(static fn (array $row): bool => $row['score'] > 0)
            ->sortByDesc('score')
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        $ids = array_values(array_unique(array_merge($featured, $rfq, $engaged)));

        if (count($ids) < $limit) {
            $fill = $activeProducts
                ->sortByDesc('is_featured')
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->reject(static fn (int $id): bool => in_array($id, $ids, true))
                ->take($limit - count($ids))
                ->values()
                ->all();

            $ids = array_merge($ids, $fill);
        }

        $ids = array_slice($ids, 0, $limit);

        return [
            'ids' => $ids,
            'featured' => count($featured),
            'rfq' => count($rfq),
            'engaged' => count($engaged),
        ];
    }

    /**
     * @return array<string, int> código OBR => puntaje (clic 5, vista 1)
     */
    private function engagementScores(): array
    {
        $scores = [];

        $rows = DB::table('analytics_events')
            ->whereIn('event', ['view_item', 'click_quote'])
            ->whereNotNull('properties')
            ->select(['event', 'properties'])
            ->orderBy('id')
            ->cursor();

        foreach ($rows as $row) {
            $payload = json_decode((string) $row->properties, true);

            if (! is_array($payload)) {
                continue;
            }

            if ($row->event === 'click_quote') {
                $itemName = trim((string) ($payload['item_name'] ?? ''));

                if (preg_match('/^(OBR-[0-9]{6})\b/u', $itemName, $matches) === 1) {
                    $scores[$matches[1]] = ($scores[$matches[1]] ?? 0) + 5;
                }

                continue;
            }

            $code = trim((string) ($payload['item_id'] ?? ''));

            if ($code !== '') {
                $scores[$code] = ($scores[$code] ?? 0) + 1;
            }
        }

        arsort($scores);

        return $scores;
    }
}
