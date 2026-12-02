<?php

namespace App\Services\Ai\Data;

final readonly class AiCompletion
{
    /**
     * @param  array<string, mixed>  $usage
     */
    public function __construct(
        public string $content,
        public ?string $reasoning,
        public array $usage,
        public string $model,
        public int $latencyMs,
    ) {}
}
