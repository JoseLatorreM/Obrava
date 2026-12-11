<?php

namespace App\Services\Catalog\Data;

final readonly class SearchOptions
{
    /**
     * @param  list<string>  $extraKeywords
     */
    public function __construct(
        public int $limit = 10,
        public array $extraKeywords = [],
        public bool $allowDescriptionFallback = true,
        public int $minScore = 20,
        public ?string $category = null,
        public ?string $brand = null,
        public ?string $unit = null,
        public bool $requireNameOrSku = false,
    ) {}
}
