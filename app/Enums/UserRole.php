<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Comercial = 'comercial';
    case Supervisor = 'supervisor';
    case Logistica = 'logistica';
    case Finanzas = 'finanzas';
    case Ventas = 'ventas';
    case Catalogo = 'catalogo';
    case Cliente = 'cliente';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador OBRAVA',
            self::Comercial, self::Ventas => 'Comercial / Comprador',
            self::Supervisor => 'Supervisor Comercial',
            self::Logistica => 'Logística',
            self::Finanzas => 'Finanzas',
            self::Catalogo => 'Catálogo',
            self::Cliente => 'Usuario Empresa / Cliente',
        };
    }

    public function isStaff(): bool
    {
        return $this !== self::Cliente;
    }

    public function canViewRestrictedCosts(): bool
    {
        return in_array($this, [self::Admin, self::Comercial, self::Supervisor, self::Finanzas, self::Ventas], true);
    }

    public function canApproveOverrides(): bool
    {
        return in_array($this, [self::Admin, self::Supervisor], true);
    }

    public function canViewDte(): bool
    {
        return in_array($this, [self::Admin, self::Comercial, self::Supervisor, self::Finanzas, self::Ventas], true);
    }

    public function canManageDte(): bool
    {
        return in_array($this, [self::Admin, self::Finanzas, self::Supervisor], true);
    }
}
