<?php

namespace App\Services\PublicQuote;

use App\Services\Ai\Rfq\Contracts\RfqLineInterpreter;
use App\Services\PublicQuote\Data\PublicQuoteDraft;
use App\Services\PublicQuote\Data\PublicQuoteLine;
use App\Support\ExtractedLineGrounding;
use App\Support\ProductRequestText;
use App\Support\Units;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Convierte una conversación pública en una cotización referencial.
 *
 * La salida nunca contiene precios: resuelve productos del catálogo activo y
 * deja las cantidades o productos faltantes marcados para confirmación.
 */
final class PublicQuoteService
{
    private const MAX_LINES = 20;

    private const SMALL_TALK = [
        'hola', 'buenas', 'buenos dias', 'buenas tardes', 'buenas noches',
        'gracias', 'ok', 'dale', 'si', 'no', 'ayuda', 'cotizar',
        'quiero cotizar', 'necesito cotizar', 'necesito una cotizacion',
    ];

    public function __construct(
        private readonly RfqLineInterpreter $interpreter,
        private readonly PublicCatalogResolver $catalog,
        private readonly PublicQuoteDraftStore $store,
        private readonly PublicPrice $publicPrice,
    ) {}

    public function build(string $transcript, bool $strictCatalog = false): ?PublicQuoteDraft
    {
        $transcript = trim($transcript);

        if ($transcript === '' || ! ProductRequestText::hasProductTokens($transcript)) {
            return null;
        }

        $lines = $this->interpret($transcript);
        $items = [];
        $invalid = 0;

        foreach ($lines as $line) {
            $description = trim((string) ($line['description'] ?? ''));

            if (mb_strlen($description) < 3 || $this->isSmallTalk($description)) {
                continue;
            }

            $validation = ExtractedLineGrounding::validate($line, $transcript);

            if (! $validation['valid']) {
                $invalid++;

                continue;
            }

            $rawSku = $line['sku'] ?? null;
            $sku = is_string($rawSku) && trim($rawSku) !== ''
                ? mb_strtoupper(mb_substr(trim($rawSku), 0, 120))
                : null;

            $matchText = trim(implode(' ', array_filter([
                $description,
                is_string($line['brand'] ?? null) ? $line['brand'] : '',
                is_string($line['model'] ?? null) ? $line['model'] : '',
                is_string($line['specs'] ?? null) ? $line['specs'] : '',
            ])));

            $product = $this->catalog->match($matchText, $sku);
            $quantity = $line['quantity'] ?? null;
            $quantity = is_numeric($quantity) && (int) $quantity > 0 ? (int) $quantity : null;

            if ($strictCatalog && ($product === null || $quantity === null)) {
                $invalid++;

                continue;
            }

            $rawUnit = $line['unit'] ?? null;
            $unitPrice = $product !== null
                ? $this->publicPrice->net($product)
                : null;

            $items[] = new PublicQuoteLine(
                description: $product?->name ?? mb_substr($description, 0, 500),
                quantity: $quantity,
                unit: $product?->unit ?: Units::normalize(is_string($rawUnit) ? $rawUnit : null),
                sku: $product?->obrava_sku ?? $sku,
                unitPrice: $unitPrice,
                inCatalog: $product !== null,
                available: $product !== null && $this->catalog->hasStock($product),
                imageUrl: $product?->primaryImageUrl(),
                productId: $product?->id,
            );

            if (count($items) >= self::MAX_LINES) {
                break;
            }
        }

        if ($items === [] || ($strictCatalog && $invalid > 0)) {
            return null;
        }

        $now = CarbonImmutable::now();
        $ttl = max(15, (int) config('obrava.ai.public_chat.draft_ttl_minutes', 60));

        $draft = new PublicQuoteDraft(
            token: Str::random(48),
            lines: $items,
            sourceText: $transcript,
            createdAt: $now,
            expiresAt: $now->addMinutes($ttl),
        );

        $this->store->put($draft);

        return $draft;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function interpret(string $transcript): array
    {
        if ($this->interpreter->isAvailable()) {
            try {
                $lines = $this->interpreter->interpret($transcript);

                if ($lines !== []) {
                    return $lines;
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $this->deterministicLines($transcript);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function deterministicLines(string $transcript): array
    {
        $rows = preg_split('/\r\n|\r|\n|;|,\s*(?=\d)|\s+y\s+(?=\d)/iu', $transcript) ?: [];
        $lines = [];

        foreach ($rows as $row) {
            $line = $this->parseDeterministicRow($row);

            if ($line === null) {
                continue;
            }

            $lines[] = $line;

            if (count($lines) >= self::MAX_LINES) {
                break;
            }
        }

        return $lines;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseDeterministicRow(string $row): ?array
    {
        $row = trim((string) preg_replace('/(\d)\.(\d{3})\b/u', '$1$2', $row));
        $row = trim((string) preg_replace(
            '/^(?:(?:necesito|quiero|busco|comprar|cotizar|me interesa)\s+)+/iu',
            '',
            $row,
        ));

        if (mb_strlen($row) < 3 || $this->isSmallTalk($row)) {
            return null;
        }

        $quantity = null;
        $unit = 'unidad';
        $description = $row;

        if (preg_match(
            '/^(\d{1,6})\s+(unidad(?:es)?|u|pares?|cajas?|packs?|sacos?|rollos?|metros?|litros?|kgs?|kilos?|baldes?|juegos?)?\s*(?:de\s+)?(.{3,})$/iu',
            $row,
            $matches,
        ) === 1) {
            $quantity = max(1, (int) $matches[1]);
            $unit = Units::normalize($matches[2] ?? null);
            $description = trim((string) ($matches[3] ?? ''));
        }

        $description = trim((string) preg_replace('/^(?:[-*•]+|\d{1,2}[.)])\s*/u', '', $description));

        if (mb_strlen($description) < 3) {
            return null;
        }

        return [
            'description' => mb_substr($description, 0, 500),
            'quantity' => $quantity,
            'unit' => $unit,
            'sku' => null,
        ];
    }

    private function isSmallTalk(string $description): bool
    {
        $clean = mb_strtolower(trim($description));

        if (in_array($clean, self::SMALL_TALK, true)) {
            return true;
        }

        return preg_match(
            '/^(hola|buenas|gracias|ok|dale|ayuda|precio|precios|cuanto|cuánto|valor|tarifa|como funciona|cómo funciona)\b/u',
            $clean,
        ) === 1;
    }
}
