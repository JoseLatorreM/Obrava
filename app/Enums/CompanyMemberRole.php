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

    /**
     * @return list<string>
     */
    public function capabilities(): array
    {
        return match ($this) {
            self::AdministradorEmpresa => [
                'Gestiona los datos de la empresa y sus departamentos',
                'Invita, revoca y asigna roles',
                'Crea requerimientos y aprueba cotizaciones',
            ],
            self::Solicitante => [
                'Crea requerimientos y carga listados',
                'Agrega productos al requerimiento B2B',
            ],
            self::Aprobador => [
                'Crea requerimientos',
                'Aprueba cotizaciones dentro de la empresa',
            ],
            self::Finanzas => [
                'Consulta cotizaciones, órdenes y facturas',
                'Gestiona pagos y comprobantes de transferencia',
            ],
            self::Lector => [
                'Consulta catálogo, cotizaciones y documentos',
                'Sin permisos de creación ni aprobación',
            ],
        };
    }
}
