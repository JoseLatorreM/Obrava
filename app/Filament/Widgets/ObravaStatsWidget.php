<?php

namespace App\Filament\Widgets;

use App\Enums\CompanyStatus;
use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\RfqStatus;
use App\Models\Company;
use App\Models\Order;
use App\Models\Quote;
use App\Models\Rfq;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ObravaStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $verifiedCompanies = Company::where('status', CompanyStatus::Activa)->count();
        $pendingCompanies = Company::where('status', CompanyStatus::PendienteVerificacion)->count();
        $openRfqs = Rfq::whereIn('status', [RfqStatus::Recibida, RfqStatus::Procesando, RfqStatus::RequiereAclaracion, RfqStatus::EnRevision])->count();
        $activeQuotes = Quote::whereIn('status', [QuoteStatus::Emitida, QuoteStatus::Enviada, QuoteStatus::EnRevision])->count();
        $activeOrders = Order::whereNotIn('status', [OrderStatus::Entregado, OrderStatus::Cancelado, OrderStatus::Rechazado])->count();

        return [
            Stat::make('Empresas activas', (string) $verifiedCompanies)
                ->description($pendingCompanies > 0 ? "{$pendingCompanies} pendientes de verificación" : 'Cuentas RUT verificadas')
                ->color($pendingCompanies > 0 ? 'warning' : 'success'),
            Stat::make('RFQs por atender', (string) $openRfqs)
                ->description('Solicitudes y excepciones abiertas')
                ->color($openRfqs > 0 ? 'warning' : 'primary'),
            Stat::make('Cotizaciones vigentes', (string) $activeQuotes)
                ->description('Emitidas o en seguimiento comercial')
                ->color('info'),
            Stat::make('Órdenes en curso', (string) $activeOrders)
                ->description('Validación, compra a proveedor o tránsito')
                ->color('success'),
        ];
    }
}
