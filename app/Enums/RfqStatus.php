<?php

namespace App\Enums;

enum RfqStatus: string
{
    case Recibida = 'recibida';
    case Procesando = 'procesando';
    case RequiereAclaracion = 'requiere_aclaracion';
    case EnRevision = 'en_revision';
    case Cotizada = 'cotizada';
    case Cerrada = 'cerrada';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Recibida => 'Recibida',
            self::Procesando => 'Procesando',
            self::RequiereAclaracion => 'Requiere aclaración',
            self::EnRevision => 'En revisión',
            self::Cotizada => 'Cotizada',
            self::Cerrada => 'Cerrada',
            self::Cancelada => 'Cancelada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Recibida, self::Procesando => 'info',
            self::RequiereAclaracion, self::EnRevision => 'warning',
            self::Cotizada, self::Cerrada => 'success',
            self::Cancelada => 'danger',
        };
    }
}
