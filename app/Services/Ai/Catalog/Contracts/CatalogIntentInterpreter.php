<?php

namespace App\Services\Ai\Catalog\Contracts;

use App\Services\Ai\Catalog\Data\CatalogIntent;

interface CatalogIntentInterpreter
{
    public function interpret(string $query): CatalogIntent;
}
