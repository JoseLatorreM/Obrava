<?php

namespace App\Enums;

enum CompanyStatus: string
{
    case PendienteVerificacion = 'pendiente_verificacion';
    case Activa = 'activa';
    case Suspendida = 'suspendida';
    case Rechazada = 'rechazada';

    public function label(): string
    {
        return match ($this) {
            self::PendienteVerificacion => 'Pendiente de verificación',
            self::Activa => 'Verificada / Activa',
            self::Suspendida => 'Suspendida',
            self::Rechazada => 'Rechazada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PendienteVerificacion => 'warning',
            self::Activa => 'success',
            self::Suspendida, self::Rechazada => 'danger',
        };
    }
}
