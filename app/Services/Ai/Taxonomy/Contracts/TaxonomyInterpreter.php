<?php

namespace App\Services\Ai\Taxonomy\Contracts;

use App\Services\Ai\Taxonomy\Data\TaxonomySuggestion;

interface TaxonomyInterpreter
{
    public function isAvailable(): bool;

    /**
     * @param  list<array{code: string, path: string}>  $candidates
     */
    public function choose(string $productText, array $candidates, ?string $offerContext = null): ?TaxonomySuggestion;
}
