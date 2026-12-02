<?php

namespace App\Services\Sii\Caf;

/**
 * Resultado de una solicitud de folios al SII.
 */
final class SiiCafRequestResult
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $xml = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $error = null,
        public readonly ?int $folioDesde = null,
        public readonly ?int $folioHasta = null,
        public readonly ?int $maxAutor = null,
        public readonly ?int $foliosDisponibles = null,
    ) {}

    public static function success(string $xml): self
    {
        if (str_starts_with($xml, "\xEF\xBB\xBF")) {
            $xml = substr($xml, 3);
        }

        $trimmed = ltrim($xml);

        // Si el SII devolvió el XML puro se conserva la declaración de
        // codificación. Solo se aísla el bloque cuando viene envuelto en HTML.
        if (! str_starts_with($trimmed, '<?xml') && ! str_starts_with($trimmed, '<AUTORIZACION')) {
            if (preg_match('/<AUTORIZACION[\s\S]*<\/AUTORIZACION>/i', $xml, $matches) === 1) {
                $xml = $matches[0];
            }
        }

        $desde = self::xmlNumber($xml, 'D');
        $hasta = self::xmlNumber($xml, 'H');

        return new self(
            success: true,
            xml: $xml,
            folioDesde: $desde,
            folioHasta: $hasta,
            maxAutor: $desde !== null && $hasta !== null ? ($hasta - $desde) + 1 : null,
        );
    }

    public static function failure(
        string $errorCode,
        string $error,
        ?int $maxAutor = null,
        ?int $foliosDisponibles = null,
    ): self {
        return new self(
            success: false,
            errorCode: $errorCode,
            error: $error,
            maxAutor: $maxAutor,
            foliosDisponibles: $foliosDisponibles,
        );
    }

    public function folios(): int
    {
        if ($this->folioDesde === null || $this->folioHasta === null) {
            return 0;
        }

        return ($this->folioHasta - $this->folioDesde) + 1;
    }

    private static function xmlNumber(string $xml, string $tag): ?int
    {
        if (preg_match("/<{$tag}>\s*(\d+)\s*<\/{$tag}>/i", $xml, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }
}
