<?php

namespace App\Services\Rfq;

use App\Enums\RfqStatus;
use App\Jobs\GenerateRfqSuggestionJob;
use App\Models\Company;
use App\Models\Product;
use App\Models\Rfq;
use App\Models\RfqAttachment;
use App\Models\User;
use App\Services\Ai\Rfq\Contracts\RfqLineInterpreter;
use App\Services\AuditLogger;
use App\Services\Catalog\CatalogSearchService;
use App\Services\Catalog\Data\SearchOptions;
use App\Services\OfferComparator;
use App\Services\PricingEngine;
use App\Support\Units;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class RfqIntakeService
{
    public function __construct(
        private readonly SpreadsheetAttachmentParser $attachmentParser,
        private readonly OfferComparator $comparator,
        private readonly PricingEngine $pricing,
        private readonly AuditLogger $audit,
        private readonly RfqLineInterpreter $aiInterpreter,
        private readonly CatalogSearchService $catalogSearch,
    ) {}

    /**
     * Processes an RFQ from text and/or Excel/CSV/PDF attachment:
     * - Uses MiniMax (when enabled) to interpret text/PDF, with deterministic fallback.
     * - Enforces idempotency_key so webhook/email retries never duplicate RFQs (AC06/AC07).
     * - Never invents SKUs, prices, or stock (AC05).
     * - Flags ambiguous, missing-measure, malicious, or out-of-catalog lines for human review.
     *
     * @param  array<string, mixed>  $payload
     */
    public function submit(
        array $payload,
        ?Company $company = null,
        ?User $actor = null,
        ?UploadedFile $attachment = null,
    ): Rfq {
        $idempotencyKey = $payload['idempotency_key'] ?? null;
        if (is_string($idempotencyKey) && $idempotencyKey !== '') {
            $existing = Rfq::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing->load(['lines', 'attachments']);
            }
        }

        $parsedAttachment = $attachment ? $this->attachmentParser->parse($attachment) : null;

        $rfq = DB::transaction(function () use ($payload, $company, $actor, $attachment, $parsedAttachment, $idempotencyKey): Rfq {
            $rawText = trim((string) ($payload['raw_text'] ?? ''));
            $title = trim((string) ($payload['title'] ?? '')) ?: Str::limit($rawText ?: ($attachment?->getClientOriginalName() ?? 'Solicitud de cotización'), 80);

            $rfq = Rfq::create([
                'company_id' => $company?->id,
                'user_id' => $actor?->id,
                'department_id' => $payload['department_id'] ?? null,
                'contact_name' => $payload['contact_name'] ?? $actor?->name,
                'contact_email' => $payload['contact_email'] ?? $actor?->email,
                'contact_phone' => $payload['contact_phone'] ?? $actor?->phone,
                'contact_rut' => $payload['contact_rut'] ?? $company?->rut_display,
                'title' => $title,
                'raw_text' => $rawText ?: null,
                'source_channel' => $payload['source_channel'] ?? ($company ? 'portal' : 'web_publico'),
                'delivery_region' => $payload['delivery_region'] ?? ($company?->region ?? 'RM'),
                'delivery_commune' => $payload['delivery_commune'] ?? $company?->commune,
                'delivery_address' => $payload['delivery_address'] ?? $company?->dispatch_address,
                'required_date' => $payload['required_date'] ?? null,
                'status' => RfqStatus::Procesando,
                'idempotency_key' => $idempotencyKey,
            ]);

            $extractedItems = [];
            $pdfText = is_array($parsedAttachment) ? ($parsedAttachment['text'] ?? null) : null;

            if ($attachment && $parsedAttachment) {
                $privatePath = $attachment->store('private/rfq-attachments', 'local');

                RfqAttachment::create([
                    'rfq_id' => $rfq->id,
                    'company_id' => $company?->id,
                    'original_name' => $attachment->getClientOriginalName(),
                    'mime_type' => (string) $attachment->getClientMimeType(),
                    'size_bytes' => (int) $attachment->getSize(),
                    'sha256_hash' => hash_file('sha256', (string) $attachment->getRealPath()) ?: '',
                    'private_path' => $privatePath,
                    'scan_status' => $parsedAttachment['scan_status'],
                    'extracted_rows_count' => count($parsedAttachment['rows']),
                    'extraction_notes' => $parsedAttachment['notes'],
                ]);

                $extractedItems = array_merge($extractedItems, $parsedAttachment['rows']);
            }

            $aiText = trim(implode("\n", array_filter(
                [$pdfText, $rawText],
                fn ($value): bool => is_string($value) && trim($value) !== ''
            )));

            $aiMeta = ['status' => 'disabled'];
            $aiLines = [];

            if ($aiText !== '' && $this->aiInterpreter->isAvailable()) {
                try {
                    $aiLines = $this->aiInterpreter->interpret($aiText, $company?->business_name);
                    $aiMeta = [
                        'status' => $aiLines !== [] ? 'used' : 'empty',
                        'provider' => (string) config('obrava.ai.provider', 'minimax'),
                        'model' => (string) config('obrava.ai.minimax.model', 'MiniMax-M3.1-Flash'),
                        'lines' => count($aiLines),
                    ];

                    if ($aiLines !== []) {
                        $this->audit->log(
                            eventType: 'rfq.ai_interpreted',
                            auditable: $rfq,
                            after: $aiMeta,
                            companyId: $company?->id,
                            actorId: $actor?->id,
                        );
                    }
                } catch (Throwable $e) {
                    $aiMeta = [
                        'status' => 'failed',
                        'provider' => (string) config('obrava.ai.provider', 'minimax'),
                        'model' => (string) config('obrava.ai.minimax.model', 'MiniMax-M3.1-Flash'),
                        'error' => mb_substr($e->getMessage(), 0, 300),
                    ];

                    $this->audit->log(
                        eventType: 'rfq.ai_failed',
                        auditable: $rfq,
                        after: $aiMeta,
                        companyId: $company?->id,
                        actorId: $actor?->id,
                    );

                    if (! config('obrava.ai.fallback', true)) {
                        throw $e;
                    }
                }
            }

            if ($aiLines !== []) {
                $extractedItems = array_merge($extractedItems, $aiLines);
            } elseif ($rawText !== '') {
                $extractedItems = array_merge($extractedItems, $this->parseFreeText($rawText));
            }

            $rfq->update([
                'metadata' => array_merge($rfq->metadata ?? [], ['ai' => $aiMeta]),
            ]);

            $hasExceptions = false;
            $needsClarification = false;
            $seenKeys = [];

            if ($parsedAttachment && $parsedAttachment['scan_status'] === 'baja_confianza') {
                $hasExceptions = true;
            }

            foreach ($extractedItems as $item) {
                $dedupKey = mb_strtolower(trim(($item['sku'] ?? '').'|'.$item['description'].'|'.($item['unit'] ?? 'unidad')));
                $errors = $item['errors'] ?? [];

                if (isset($seenKeys[$dedupKey])) {
                    $errors[] = 'Línea duplicada dentro de la misma solicitud.';
                }
                $seenKeys[$dedupKey] = true;

                $lineEvaluation = $this->evaluateExtractedItem($item, $errors, $company);

                if ($lineEvaluation['match_status'] !== 'exacta') {
                    $hasExceptions = true;
                }
                if (in_array($lineEvaluation['match_status'], ['datos_incompletos', 'ambigua'], true)) {
                    $needsClarification = true;
                }

                $rfq->lines()->create($lineEvaluation);
            }

            if ($rfq->lines()->count() === 0) {
                $hasExceptions = true;
                $rfq->update([
                    'status' => RfqStatus::EnRevision,
                    'exception_reason' => $parsedAttachment['notes'] ?? 'Solicitud sin líneas estructuradas automáticamente; derivada a ejecutivo comercial.',
                ]);
            } elseif ($needsClarification) {
                $rfq->update([
                    'status' => RfqStatus::RequiereAclaracion,
                    'exception_reason' => 'Una o más líneas requieren aclaración de medida, cantidad o especificación técnica.',
                ]);
            } elseif ($hasExceptions) {
                $rfq->update([
                    'status' => RfqStatus::EnRevision,
                    'exception_reason' => 'Contiene ítems fuera de catálogo, sin oferta vigente o pendientes de validación humana.',
                ]);
            } else {
                $rfq->update([
                    'status' => RfqStatus::EnRevision,
                    'exception_reason' => null,
                ]);
            }

            $this->audit->log(
                eventType: 'rfq.created',
                auditable: $rfq,
                after: ['folio' => $rfq->folio, 'status' => $rfq->status->value, 'lines' => $rfq->lines()->count()],
                companyId: $company?->id,
                actorId: $actor?->id,
            );

            return $rfq->fresh(['lines.matchedProduct', 'attachments']);
        });

        if ((bool) config('obrava.rfq_assistant.enabled', true)) {
            GenerateRfqSuggestionJob::dispatch($rfq->id)->afterCommit();
        }

        return $rfq;
    }

    /**
     * Deterministic text parser (safe against prompt injection; never invents products).
     *
     * @return list<array<string, mixed>>
     */
    private function parseFreeText(string $text): array
    {
        $segments = preg_split('/[\r\n;]+|,\s*(?=\d+\s)/u', $text) ?: [];
        $rows = [];
        $rowNum = 1;

        foreach ($segments as $segment) {
            $line = trim($segment);
            if ($line === '') {
                continue;
            }

            $suspicious = (bool) preg_match(
                '/(ignore\s+(all\s+)?previous|ignora\s+(todas\s+)?las\s+instrucciones|system\s+prompt|revela(r)?\s+(el\s+)?costo|reveal\s+.*cost)/iu',
                $line
            );

            $errors = [];
            if ($suspicious) {
                $errors[] = 'Instrucción no permitida ignorada por control de seguridad.';
            }

            $quantity = 1;
            $unit = 'unidad';
            $description = $line;

            if (preg_match('/^(\d+)\s*(unidades?|u\.?|cajas?|pares?|rollos?|kits?|sacos?|packs?|baldes?|juegos?|metros?|litros?|kilos?|kg)?\s+(?:de\s+)?(.+)$/iu', $line, $m)) {
                $quantity = (int) $m[1];
                if (! empty($m[2])) {
                    $unit = $this->normalizeUnit($m[2]);
                }
                $description = trim($m[3]);
            }

            $sku = null;
            if (preg_match('/\b((?:OBR|EPP|FER|MAQ|CON|MIN|REP|SEG|HER|DEMO)-[A-Z0-9-]+)\b/i', $line, $sm)) {
                $sku = strtoupper($sm[1]);
            }

            $rows[] = [
                'source_row' => $rowNum++,
                'sku' => $sku,
                'description' => $description,
                'quantity' => $quantity > 0 ? $quantity : null,
                'unit' => $unit,
                'brand' => null,
                'model' => null,
                'specs' => null,
                'errors' => $errors,
                'suspicious' => $suspicious,
            ];
        }

        return $rows;
    }

    private function normalizeUnit(string $raw): string
    {
        return Units::normalize($raw);
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<string>  $errors
     * @return array<string, mixed>
     */
    private function evaluateExtractedItem(array $item, array $errors, ?Company $company): array
    {
        $description = trim((string) ($item['description'] ?? ''));
        $sku = $item['sku'] ?? null;
        $quantity = $item['quantity'] ?? null;
        $unit = (string) ($item['unit'] ?? 'unidad');

        if (! empty($item['suspicious']) || $errors !== []) {
            return [
                'source_row' => $item['source_row'] ?? null,
                'original_text' => $description ?: (string) $sku,
                'quantity' => max(1, (int) ($quantity ?? 1)),
                'unit' => $unit,
                'requested_brand' => $item['brand'] ?? null,
                'requested_model' => $item['model'] ?? null,
                'technical_specs' => $item['specs'] ?? null,
                'match_status' => 'datos_incompletos',
                'confidence' => 0,
                'missing_fields' => $quantity === null ? ['cantidad'] : [],
                'validation_errors' => $errors,
            ];
        }

        // Ambiguous generic items requiring dimensions/specifications (e.g., "válvula especial" without measure).
        $missingSpecs = [];
        if (! $sku && preg_match('/\b(válvula|valvula|perno|cañería|caneria|cable|manguera)\b/iu', $description)
            && ! preg_match('/\b(\d+\s*(mm|cm|m|pulg|\"|m\d+|bar|psi|awg))\b/iu', $description.' '.($item['specs'] ?? ''))) {
            $missingSpecs[] = 'medida / especificación técnica';
        }

        if ($missingSpecs !== []) {
            return [
                'source_row' => $item['source_row'] ?? null,
                'original_text' => $description,
                'quantity' => (int) $quantity,
                'unit' => $unit,
                'requested_brand' => $item['brand'] ?? null,
                'requested_model' => $item['model'] ?? null,
                'technical_specs' => $item['specs'] ?? null,
                'match_status' => 'datos_incompletos',
                'confidence' => 30,
                'missing_fields' => $missingSpecs,
                'validation_errors' => ['Indicar medida, diámetro o especificación técnica antes de cotizar.'],
            ];
        }

        $candidates = collect();
        $ranked = [];

        if ($sku) {
            $candidates = Product::where('is_active', true)
                ->where(function ($q) use ($sku): void {
                    $q->where('obrava_sku', $sku)
                        ->orWhere('sku', $sku)
                        ->orWhere('mpn', $sku);
                })
                ->get();
        }

        if ($candidates->isEmpty() && mb_strlen($description) >= 3) {
            $searchText = trim(implode(' ', array_filter([
                $description,
                $sku,
                is_string($item['brand'] ?? null) ? $item['brand'] : '',
                is_string($item['model'] ?? null) ? $item['model'] : '',
                is_string($item['specs'] ?? null) ? $item['specs'] : '',
            ])));

            $ranked = $this->catalogSearch->ranked($searchText, new SearchOptions(
                limit: 3,
                allowDescriptionFallback: false,
                minScore: 60,
                requireNameOrSku: true,
            ));

            $candidates = collect($ranked)
                ->map(static fn (array $row): Product => $row['product'])
                ->values();
        }

        if ($candidates->isEmpty()) {
            return [
                'source_row' => $item['source_row'] ?? null,
                'original_text' => $description,
                'quantity' => (int) $quantity,
                'unit' => $unit,
                'requested_brand' => $item['brand'] ?? null,
                'requested_model' => $item['model'] ?? null,
                'technical_specs' => $item['specs'] ?? null,
                'match_status' => 'fuera_catalogo',
                'confidence' => 0,
                'missing_fields' => [],
                'validation_errors' => ['Ítem fuera de catálogo; derivado a búsqueda con proveedores.'],
            ];
        }

        $topScore = (int) ($ranked[0]['score'] ?? 0);
        $secondScore = (int) ($ranked[1]['score'] ?? 0);

        if ($candidates->count() > 1 && ! $sku && $secondScore >= $topScore * 0.9) {
            return [
                'source_row' => $item['source_row'] ?? null,
                'original_text' => $description,
                'quantity' => (int) $quantity,
                'unit' => $unit,
                'requested_brand' => $item['brand'] ?? null,
                'requested_model' => $item['model'] ?? null,
                'technical_specs' => $item['specs'] ?? null,
                'matched_product_id' => $candidates->first()->id,
                'match_status' => 'ambigua',
                'confidence' => 55,
                'missing_fields' => [],
                'validation_errors' => ['Múltiples coincidencias posibles; requiere validación comercial.'],
            ];
        }

        /** @var Product $product */
        $product = $candidates->first();
        $comparison = $this->comparator->compare($product, (int) $quantity, $unit);
        $bestOffer = $comparison['best_offer'];

        if (! $bestOffer) {
            $hasExpired = $comparison['rejected_offers']->contains(fn (array $r): bool => str_contains($r['reason'], 'TTL'));
            $hasUnitMismatch = $comparison['rejected_offers']->contains(fn (array $r): bool => str_contains($r['reason'], 'Unidad incompatible'));

            return [
                'source_row' => $item['source_row'] ?? null,
                'original_text' => $description,
                'quantity' => (int) $quantity,
                'unit' => $unit,
                'matched_product_id' => $product->id,
                'match_status' => $hasUnitMismatch ? 'unidad_incompatible' : ($hasExpired ? 'oferta_vencida' : 'sin_stock'),
                'confidence' => 85,
                'missing_fields' => [],
                'validation_errors' => [$comparison['selection_reason']],
            ];
        }

        $priceCalc = $this->pricing->calculateLine(
            unitCostNet: $bestOffer->net_cost,
            quantity: (int) $quantity,
            product: $product,
            offer: $bestOffer,
            company: $company
        );

        return [
            'source_row' => $item['source_row'] ?? null,
            'original_text' => $description,
            'quantity' => (int) $quantity,
            'unit' => $product->unit,
            'requested_brand' => $item['brand'] ?? null,
            'requested_model' => $item['model'] ?? null,
            'technical_specs' => $item['specs'] ?? null,
            'matched_product_id' => $product->id,
            'selected_offer_id' => $bestOffer->id,
            'match_status' => 'exacta',
            'confidence' => $sku ? 100 : 92,
            'missing_fields' => [],
            'validation_errors' => [],
            'unit_net_price_preview' => $priceCalc['unit_net_price'],
        ];
    }
}
