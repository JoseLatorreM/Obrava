<?php

namespace App\Enums;

enum QuoteStatus: string
{
    case Borrador = 'borrador';
    case Nueva = 'nueva';
    case EnRevision = 'en_revision';
    case Emitida = 'emitida';
    case Enviada = 'enviada';
    case Aceptada = 'aceptada';
    case Rechazada = 'rechazada';
    case Vencida = 'vencida';
    case Sustituida = 'sustituida';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Nueva => 'Nueva',
            self::EnRevision => 'En revisión',
            self::Emitida, self::Enviada => 'Emitida',
            self::Aceptada => 'Aceptada',
            self::Rechazada => 'Rechazada',
            self::Vencida => 'Vencida',
            self::Sustituida => 'Sustituida por nueva versión',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Borrador, self::Nueva, self::EnRevision => 'warning',
            self::Emitida, self::Enviada => 'info',
            self::Aceptada => 'success',
            self::Rechazada, self::Vencida, self::Sustituida => 'danger',
        };
    }
}
