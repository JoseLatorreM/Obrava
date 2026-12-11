<?php

namespace App\Services\Ai\Taxonomy\Data;

final readonly class TaxonomySuggestion
{
    public function __construct(
        public string $code,
        public int $confidence,
        public ?string $reason,
    ) {}
}
