<?php

namespace App\Services\Sii;

use Derafu\L10n\Cl\Rut\Rut;
use DomainException;
use Throwable;

/**
 * Datos de transporte que exige la guía de despacho (DTE 52).
 */
class SiiGuideTransport
{
    private const MAX_PATENTE = 8;

    private const MAX_CHOFER = 30;

    private const MAX_DIRECCION = 70;

    private const MAX_COMUNA = 20;

    public function __construct(
        public readonly int $tipoDespacho,
        public readonly int $indTraslado,
        public readonly string $patente,
        public readonly string $rutTrans,
        public readonly string $rutChofer,
        public readonly string $nombreChofer,
        public readonly ?string $fechaSalida,
        public readonly ?string $horaSalida,
        public readonly string $dirDest,
        public readonly string $cmnaDest,
        public readonly string $ciudadDest,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $tipoDespacho = (int) ($data['tipo_despacho'] ?? 0);
        $indTraslado = (int) ($data['ind_traslado'] ?? 0);
        $patente = mb_strtoupper(trim((string) ($data['patente'] ?? '')));
        $rutTrans = trim((string) ($data['rut_trans'] ?? ''));
        $rutChofer = trim((string) ($data['rut_chofer'] ?? ''));
        $nombreChofer = trim((string) ($data['nombre_chofer'] ?? ''));
        $dirDest = trim((string) ($data['dir_dest'] ?? ''));
        $cmnaDest = trim((string) ($data['cmna_dest'] ?? ''));
        $ciudadDest = trim((string) ($data['ciudad_dest'] ?? ''));

        self::assertRange($tipoDespacho, 1, 3, 'tipo de despacho');
        self::assertRange($indTraslado, 1, 7, 'tipo de traslado');

        if ($dirDest === '' || $cmnaDest === '') {
            throw new DomainException('La guía de despacho requiere dirección y comuna de destino.');
        }

        if ($tipoDespacho !== 1) {
            if ($patente === '') {
                throw new DomainException('La guía de despacho por cuenta del emisor requiere patente del vehículo.');
            }

            if ($rutChofer === '' || $nombreChofer === '') {
                throw new DomainException('La guía de despacho por cuenta del emisor requiere RUT y nombre del chofer.');
            }
        }

        return new self(
            tipoDespacho: $tipoDespacho,
            indTraslado: $indTraslado,
            patente: mb_substr($patente, 0, self::MAX_PATENTE),
            rutTrans: self::normalizeRut($rutTrans),
            rutChofer: self::normalizeRut($rutChofer),
            nombreChofer: mb_substr($nombreChofer, 0, self::MAX_CHOFER),
            fechaSalida: self::nullableDate($data['fecha_salida'] ?? null),
            horaSalida: self::nullableTime($data['hora_salida'] ?? null),
            dirDest: mb_substr($dirDest, 0, self::MAX_DIRECCION),
            cmnaDest: mb_substr($cmnaDest, 0, self::MAX_COMUNA),
            ciudadDest: mb_substr($ciudadDest !== '' ? $ciudadDest : $cmnaDest, 0, self::MAX_COMUNA),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tipo_despacho' => $this->tipoDespacho,
            'ind_traslado' => $this->indTraslado,
            'patente' => $this->patente,
            'rut_trans' => $this->rutTrans,
            'rut_chofer' => $this->rutChofer,
            'nombre_chofer' => $this->nombreChofer,
            'fecha_salida' => $this->fechaSalida,
            'hora_salida' => $this->horaSalida,
            'dir_dest' => $this->dirDest,
            'cmna_dest' => $this->cmnaDest,
            'ciudad_dest' => $this->ciudadDest,
        ];
    }

    private static function assertRange(int $value, int $min, int $max, string $label): void
    {
        if ($value < $min || $value > $max) {
            throw new DomainException("El {$label} de la guía de despacho no es válido.");
        }
    }

    private static function normalizeRut(string $rut): string
    {
        if ($rut === '') {
            return '';
        }

        try {
            Rut::validate($rut);
        } catch (Throwable) {
            throw new DomainException("El RUT [{$rut}] de la guía de despacho no es válido.");
        }

        return Rut::format($rut);
    }

    private static function nullableDate(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? mb_substr($value, 0, 10) : null;
    }

    private static function nullableTime(mixed $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{2}:\d{2}$/', $value) === 1) {
            $value .= ':00';
        }

        return mb_substr($value, 0, 8);
    }
}
