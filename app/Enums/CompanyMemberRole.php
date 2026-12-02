<?php

namespace App\Enums;

enum CompanyMemberRole: string
{
    case AdministradorEmpresa = 'administrador_empresa';
    case Solicitante = 'solicitante';
    case Aprobador = 'aprobador';
    case Finanzas = 'finanzas';
    case Lector = 'lector';

    public function label(): string
    {
        return match ($this) {
            self::AdministradorEmpresa => 'Administrador empresa',
            self::Solicitante => 'Solicitante',
            self::Aprobador => 'Aprobador',
            self::Finanzas => 'Finanzas',
            self::Lector => 'Lector',
        };
    }

    public function canCreateRfq(): bool
    {
        return in_array($this, [self::AdministradorEmpresa, self::Solicitante, self::Aprobador], true);
    }

    public function canApproveQuotes(): bool
    {
        return in_array($this, [self::AdministradorEmpresa, self::Aprobador], true);
    }

    public function canManageCompany(): bool
    {
        return $this === self::AdministradorEmpresa;
    }

    public function canManageCatalog(): bool
    {
        return in_array($this, [self::AdministradorEmpresa, self::Solicitante, self::Aprobador], true);
    }
}
