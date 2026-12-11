<?php

namespace App\Services\Ai\Rfq\Contracts;

interface RfqResponseInterpreter
{
    public function isAvailable(): bool;

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    public function draft(array $context): ?array;
}
