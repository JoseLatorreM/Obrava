<?php

namespace App\Services\Ai\Rfq\Contracts;

interface RfqLineInterpreter
{
    public function isAvailable(): bool;

    /**
     * Convierte texto libre o el texto extraído de un PDF en líneas estructuradas.
     *
     * @return list<array{
     *   source_row: ?int,
     *   sku: ?string,
     *   description: string,
     *   quantity: ?int,
     *   unit: string,
     *   brand: ?string,
     *   model: ?string,
     *   specs: ?string,
     *   confidence: float,
     *   errors?: list<string>
     * }>
     */
    public function interpret(string $text, ?string $companyName = null): array;
}
