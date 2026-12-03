<?php

namespace App\Services\PublicQuote\Data;

use Carbon\CarbonImmutable;

final readonly class PublicQuoteDraft
{
    /**
     * @param  list<PublicQuoteLine>  $lines
     */
    public function __construct(
        public string $token,
        public array $lines,
        public string $sourceText,
        public CarbonImmutable $createdAt,
        public CarbonImmutable $expiresAt,
    ) {}

    public function folio(): string
    {
        return 'PRE-'.mb_strtoupper(mb_substr($this->token, 0, 6));
    }

    public function isExpired(): bool
    {
        return $this->expiresAt->isPast();
    }

    public function netSubtotal(): int
    {
        $total = 0;

        foreach ($this->lines as $line) {
            $total += $line->lineTotal() ?? 0;
        }

        return $total;
    }

    public function hasUnpricedLines(): bool
    {
        foreach ($this->lines as $line) {
            if ($line->lineTotal() === null) {
                return true;
            }
        }

        return false;
    }

    public function tax(int $taxRate): int
    {
        return (int) round($this->netSubtotal() * (max(0, $taxRate) / 100));
    }

    public function total(int $taxRate): int
    {
        return $this->netSubtotal() + $this->tax($taxRate);
    }

    public function toRequirementText(): string
    {
        $lines = [];

        foreach ($this->lines as $line) {
            $parts = $line->quantity !== null
                ? [(string) $line->quantity, $line->unit]
                : ['Cantidad a confirmar', $line->unit];

            if ($line->sku) {
                $parts[] = $line->sku;
            }

            $parts[] = $line->description;
            $lines[] = implode(' ', $parts);
        }

        return implode("\n", $lines);
    }

    /**
     * @return array{
     *     token: string,
     *     lines: list<array<string, mixed>>,
     *     source_text: string,
     *     created_at: string,
     *     expires_at: string
     * }
     */
    public function toArray(): array
    {
        return [
            'token' => $this->token,
            'lines' => array_map(
                fn (PublicQuoteLine $line): array => $line->toArray(),
                $this->lines,
            ),
            'source_text' => $this->sourceText,
            'created_at' => $this->createdAt->toIso8601String(),
            'expires_at' => $this->expiresAt->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $rawLines = is_array($data['lines'] ?? null) ? $data['lines'] : [];

        return new self(
            token: (string) ($data['token'] ?? ''),
            lines: array_values(array_map(
                fn (array $line): PublicQuoteLine => PublicQuoteLine::fromArray($line),
                array_filter($rawLines, 'is_array'),
            )),
            sourceText: (string) ($data['source_text'] ?? ''),
            createdAt: CarbonImmutable::parse((string) ($data['created_at'] ?? 'now')),
            expiresAt: CarbonImmutable::parse((string) ($data['expires_at'] ?? 'now')),
        );
    }
}
