<?php

namespace App\Services\ProductSync;

use App\Models\ApiSource;
use App\Services\ProductSync\Connectors\GenericRestConnector;
use App\Services\ProductSync\Connectors\MockConnector;
use App\Services\ProductSync\Contracts\ProductSourceConnector;
use InvalidArgumentException;

class ConnectorFactory
{
    public function make(ApiSource $source): ProductSourceConnector
    {
        return match ($source->driver) {
            'mock' => new MockConnector,
            'rest' => new GenericRestConnector($source),
            default => throw new InvalidArgumentException("Conector no soportado: {$source->driver}"),
        };
    }
}
