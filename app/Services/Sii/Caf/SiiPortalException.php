<?php

namespace App\Services\Sii\Caf;

use RuntimeException;

/**
 * Error controlado del portal SII, con un código estable para que la capa de
 * servicio pueda traducirlo a un mensaje para el usuario.
 */
final class SiiPortalException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
    ) {
        parent::__construct($message);
    }
}
