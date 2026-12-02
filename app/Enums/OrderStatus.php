<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendienteValidacion = 'pendiente_validacion';
    case PendientePago = 'pendiente_pago';
    case Confirmado = 'confirmado';
    case Pagado = 'pagado';
    case CompraProveedor = 'compra_proveedor';
    case EnPreparacion = 'en_preparacion';
    case EnTransito = 'en_transito';
    case Despachado = 'despachado';
    case ListoRetiro = 'listo_retiro';
    case EntregaParcial = 'entrega_parcial';
    case Entregado = 'entregado';
    case Incidencia = 'incidencia';
    case Cancelado = 'cancelado';
    case Rechazado = 'rechazado';

    public function label(): string
    {
        return match ($this) {
            self::PendienteValidacion => 'Pendiente de validación',
            self::PendientePago => 'Pendiente de pago',
            self::Confirmado => 'Confirmado',
            self::Pagado => 'Pagado',
            self::CompraProveedor => 'Orden a proveedor',
            self::EnPreparacion => 'En preparación',
            self::EnTransito, self::Despachado => 'En tránsito',
            self::ListoRetiro => 'Listo para retiro',
            self::EntregaParcial => 'Entrega parcial',
            self::Entregado => 'Entregado',
            self::Incidencia => 'Con incidencia',
            self::Cancelado => 'Cancelado',
            self::Rechazado => 'Pago rechazado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PendienteValidacion, self::PendientePago, self::EntregaParcial => 'warning',
            self::Confirmado, self::Pagado, self::Entregado => 'success',
            self::CompraProveedor, self::EnPreparacion, self::EnTransito, self::Despachado, self::ListoRetiro => 'info',
            self::Incidencia, self::Cancelado, self::Rechazado => 'danger',
        };
    }
}
