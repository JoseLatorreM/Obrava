<?php

namespace App\Services\Catalog\Data;

/**
 * Resultado de normalizar un título de producto antes de publicarlo.
 */
final class NormalizedTitle
{
    public function __construct(
        public readonly string $original,
        public readonly string $title,
        public readonly ?string $extractedCode = null,
        public readonly ?string $reviewReason = null,
    ) {}

    public function changed(): bool
    {
        return $this->title !== $this->original;
    }

    public function needsReview(): bool
    {
        return $this->reviewReason !== null;
    }
}
