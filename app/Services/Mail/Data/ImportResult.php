<?php

namespace App\Services\Mail\Data;

/**
 * Resultado de una importación de contactos.
 */
final class ImportResult
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(
        public readonly int $total = 0,
        public readonly int $created = 0,
        public readonly int $duplicates = 0,
        public readonly int $invalid = 0,
        public readonly int $suppressed = 0,
        public readonly array $errors = [],
    ) {}

    public function summary(): string
    {
        return sprintf(
            '%d filas · %d creados · %d duplicados · %d inválidos · %d suprimidos',
            $this->total,
            $this->created,
            $this->duplicates,
            $this->invalid,
            $this->suppressed,
        );
    }
}
