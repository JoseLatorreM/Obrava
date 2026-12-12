<?php

namespace App\Services\Rfq;

use App\Enums\RfqSuggestionStatus;
use App\Models\Rfq;
use App\Models\RfqSuggestion;
use App\Models\User;
use App\Services\Ai\Rfq\Contracts\RfqResponseInterpreter;
use App\Services\AuditLogger;

/**
 * Genera borradores de respuesta para un RFQ y los deja para revisión humana.
 * Nunca modifica líneas, precios, stock ni emite cotizaciones.
 */
final class RfqSuggestionService
{
    private const MAX_QUESTIONS = 6;

    private const MAX_LINE_REASON = 300;

    public function __construct(
        private readonly RfqResponseInterpreter $interpreter,
        private readonly RfqSuggestionContextBuilder $contextBuilder,
        private readonly AuditLogger $audit,
    ) {}

    public function generate(Rfq $rfq, ?User $actor = null): ?RfqSuggestion
    {
        if (! $this->interpreter->isAvailable()) {
            return null;
        }

        $context = $this->contextBuilder->build($rfq);
        $raw = $this->interpreter->draft($context['payload']);

        if ($raw === null) {
            $this->audit->log('rfq.suggestion_failed', $rfq, after: [
                'reason' => 'La IA no entregó un borrador válido.',
            ], actorId: $actor?->id);

            return null;
        }

        $lines = $this->sanitizeLines(
            $raw['lines'] ?? [],
            $context['allowed'],
            $context['products'],
            $context['texts'],
        );
        $questions = $this->strings($raw['clarifying_questions'] ?? []);
        $summary = trim((string) ($raw['summary'] ?? ''));
        $draft = trim((string) ($raw['draft_response'] ?? ''));

        if ($summary === '' && $draft === '' && $lines === [] && $questions === []) {
            $this->audit->log('rfq.suggestion_failed', $rfq, after: [
                'reason' => 'Borrador vacío.',
            ], actorId: $actor?->id);

            return null;
        }

        $haystack = $summary.' '.$draft.' '.implode(' ', array_map(
            static fn (array $line): string => (string) ($line['reason'] ?? ''),
            $lines,
        ));

        if ($this->mentionsPricing($haystack)) {
            $this->audit->log('rfq.suggestion_blocked', $rfq, after: [
                'reason' => 'El borrador contenía precios, stock, plazos o descuentos.',
            ], actorId: $actor?->id);

            return null;
        }

        $aiMeta = is_array($raw['_meta'] ?? null) ? $raw['_meta'] : [];
        $model = (string) ($aiMeta['model'] ?? (config('obrava.rfq_assistant.model') ?: config('obrava.ai.minimax.model', 'MiniMax-M3.1-Flash')));

        $suggestion = RfqSuggestion::create([
            'rfq_id' => $rfq->id,
            'company_id' => $rfq->company_id,
            'status' => RfqSuggestionStatus::Pendiente,
            'summary' => $summary !== '' ? mb_substr($summary, 0, 1000) : null,
            'clarifying_questions' => $questions,
            'line_suggestions' => $lines,
            'draft_response' => $draft !== '' ? mb_substr($draft, 0, 8000) : null,
            'provider' => (string) config('obrava.ai.provider', 'minimax'),
            'model' => $model,
            'metadata' => [
                'lines' => count($lines),
                'questions' => count($questions),
                'context_lines' => count($context['payload']['lines']),
                'model' => $model,
                'ai' => $aiMeta,
            ],
        ]);

        $this->audit->log('rfq.suggestion_generated', $rfq, after: [
            'suggestion_id' => $suggestion->id,
            'lines' => count($lines),
            'questions' => count($questions),
        ], actorId: $actor?->id);

        return $suggestion;
    }

    public function dismiss(RfqSuggestion $suggestion, ?User $actor = null): RfqSuggestion
    {
        $suggestion->update([
            'status' => RfqSuggestionStatus::Descartada,
            'reviewed_by' => $actor?->id ?? auth()->id(),
            'reviewed_at' => now(),
        ]);

        $this->audit->log('rfq.suggestion_dismissed', $suggestion->rfq, after: [
            'suggestion_id' => $suggestion->id,
        ], actorId: $actor?->id);

        return $suggestion->fresh();
    }

    public function markUsed(RfqSuggestion $suggestion, ?User $actor = null): RfqSuggestion
    {
        $suggestion->update([
            'status' => RfqSuggestionStatus::Usada,
            'reviewed_by' => $actor?->id ?? auth()->id(),
            'reviewed_at' => now(),
        ]);

        $this->audit->log('rfq.suggestion_used', $suggestion->rfq, after: [
            'suggestion_id' => $suggestion->id,
        ], actorId: $actor?->id);

        return $suggestion->fresh();
    }

    /**
     * @param  array<int, mixed>  $rawLines
     * @param  array<int, list<int>>  $allowed
     * @param  array<int, array<string, mixed>>  $products
     * @param  array<int, string>  $texts
     * @return list<array<string, mixed>>
     */
    private function sanitizeLines(array $rawLines, array $allowed, array $products, array $texts): array
    {
        $result = [];
        $seen = [];

        foreach ($rawLines as $row) {
            if (! is_array($row)) {
                continue;
            }

            $lineId = (int) ($row['line_id'] ?? 0);

            if (! isset($allowed[$lineId]) || isset($seen[$lineId])) {
                continue;
            }

            $action = (string) ($row['action'] ?? 'ask');

            if (! in_array($action, ['confirm', 'ask', 'alternative', 'out_of_catalog'], true)) {
                $action = 'ask';
            }

            $productId = is_numeric($row['suggested_product_id'] ?? null)
                ? (int) $row['suggested_product_id']
                : null;

            if ($productId !== null && ! in_array($productId, $allowed[$lineId], true)) {
                $productId = null;
            }

            $product = $productId !== null ? ($products[$productId] ?? null) : null;

            $result[] = [
                'line_id' => $lineId,
                'requested' => mb_substr($texts[$lineId] ?? '', 0, 300),
                'action' => $action,
                'product_id' => $productId,
                'product_name' => $product['name'] ?? null,
                'product_sku' => $product['sku'] ?? null,
                'product_category' => $product['category'] ?? null,
                'reason' => mb_substr(trim((string) ($row['reason'] ?? '')), 0, self::MAX_LINE_REASON) ?: null,
            ];

            $seen[$lineId] = true;
        }

        return $result;
    }

    private function mentionsPricing(string $text): bool
    {
        return (bool) preg_match(
            '/(?:\$\s?\d|\b(?:precio|costo|valor|margen|descuento|stock|disponibilidad|plazo)\b[^\n]{0,20}\d)/iu',
            $text,
        );
    }

    /**
     * @return list<string>
     */
    private function strings(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $result = [];

        foreach ($value as $item) {
            if (! is_string($item)) {
                continue;
            }

            $item = trim($item);

            if ($item === '') {
                continue;
            }

            $result[] = mb_substr($item, 0, 200);

            if (count($result) >= self::MAX_QUESTIONS) {
                break;
            }
        }

        return $result;
    }
}
