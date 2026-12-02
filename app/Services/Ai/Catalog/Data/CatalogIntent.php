<?php

namespace App\Services\Ai\Catalog\Data;

final readonly class CatalogIntent
{
    /**
     * @param  list<string>  $keywords
     */
    public function __construct(
        public array $keywords,
        public ?string $category,
        public ?string $unit,
        public ?string $brand,
        public string $summary,
    ) {}

    /**
     * @return array{keywords: list<string>, category: ?string, unit: ?string, brand: ?string, summary: string}
     */
    public function toArray(): array
    {
        return [
            'keywords' => $this->keywords,
            'category' => $this->category,
            'unit' => $this->unit,
            'brand' => $this->brand,
            'summary' => $this->summary,
        ];
    }
}
