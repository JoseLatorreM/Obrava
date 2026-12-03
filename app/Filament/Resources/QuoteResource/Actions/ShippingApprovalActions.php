<?php

namespace App\Filament\Resources\QuoteResource\Actions;

use App\Enums\DeliveryMethod;
use App\Enums\ShippingStatus;
use App\Models\Quote;
use App\Services\Shipping\ShippingApprovalService;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

/**
 * Acciones de aprobación de despacho Rev 1.2 (solo Dirección/Admin).
 */
class ShippingApprovalActions
{
    public static function approve(): Action
    {
        return Action::make('approveShipping')
            ->label('Aprobar despacho')
            ->icon('heroicon-o-truck')
            ->color('warning')
            ->visible(fn (Quote $record): bool => self::canReview($record))
            ->modalHeading('Aprobar condición de despacho')
            ->modalDescription('El cargo se mantiene por defecto. Un beneficio parcial o total debe dejar la contribución sobre el mínimo vigente.')
            ->schema([
                Placeholder::make('shipping_context')
                    ->label('Condición actual')
                    ->content(fn (Quote $record): string => self::context($record))
                    ->columnSpanFull(),
                TextInput::make('benefit_net')
                    ->label('Beneficio de despacho ($)')
                    ->numeric()
                    ->prefix('$')
                    ->minValue(0)
                    ->maxValue(fn (Quote $record): int => max(0, (int) $record->shipping_tariff_net))
                    ->default(0)
                    ->required()
                    ->helperText('0 mantiene el cargo completo; el máximo deja el despacho en $0. Se valida la contribución resultante.'),
                Textarea::make('notes')
                    ->label('Fundamento de la aprobación')
                    ->rows(3)
                    ->maxLength(1000)
                    ->columnSpanFull(),
            ])
            ->action(function (Quote $record, array $data, ShippingApprovalService $service): void {
                try {
                    $result = $service->approve(
                        quote: $record,
                        actor: auth()->user(),
                        benefitNet: (int) $data['benefit_net'],
                        notes: $data['notes'] ?? null,
                    );

                    Notification::make()
                        ->title('Despacho aprobado')
                        ->body(sprintf(
                            'Beneficio $%s · Contribución resultante $%s (%s%%).',
                            number_format($result['simulation']['benefit_net'], 0, ',', '.'),
                            number_format($result['simulation']['contribution_net'], 0, ',', '.'),
                            number_format($result['simulation']['contribution_percent'], 1, ',', '.'),
                        ))
                        ->success()
                        ->send();
                } catch (\Throwable $exception) {
                    Notification::make()
                        ->title('No se pudo aprobar el despacho')
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function resolve(): Action
    {
        return Action::make('resolveShipping')
            ->label('Resolver despacho pendiente')
            ->icon('heroicon-o-clipboard-document-check')
            ->color('warning')
            ->visible(fn (Quote $record): bool => (bool) auth()->user()?->isAdmin()
                && $record->delivery_method === DeliveryMethod::Despacho
                && $record->shipping_status === ShippingStatus::PendienteDespacho)
            ->schema([
                TextInput::make('zone_name')
                    ->label('Zona / referencia logística')
                    ->required()
                    ->maxLength(120)
                    ->default(fn (Quote $record): string => $record->shipping_zone_name ?: 'Cotización manual'),
                TextInput::make('tariff_net')
                    ->label('Tarifa al cliente ($ neto)')
                    ->numeric()
                    ->prefix('$')
                    ->required()
                    ->minValue(1),
                TextInput::make('cost_net')
                    ->label('Costo logístico ($ neto)')
                    ->numeric()
                    ->prefix('$')
                    ->required()
                    ->minValue(1),
                TextInput::make('threshold_net')
                    ->label('Umbral negociable ($ neto)')
                    ->numeric()
                    ->prefix('$')
                    ->helperText('Opcional. Si la mercadería neta lo supera, la condición queda NEGOCIABLE.'),
                Textarea::make('notes')
                    ->label('Fundamento / validación de cobertura')
                    ->rows(3)
                    ->columnSpanFull(),
            ])
            ->action(function (Quote $record, array $data, ShippingApprovalService $service): void {
                try {
                    $service->resolve(
                        quote: $record,
                        actor: auth()->user(),
                        zoneName: (string) $data['zone_name'],
                        tariffNet: (int) $data['tariff_net'],
                        costNet: (int) $data['cost_net'],
                        thresholdNet: isset($data['threshold_net']) && $data['threshold_net'] !== '' ? (int) $data['threshold_net'] : null,
                        notes: $data['notes'] ?? null,
                    );

                    Notification::make()
                        ->title('Despacho resuelto')
                        ->body('La cotización ya puede seguir el flujo de aprobación o confirmación según su condición.')
                        ->success()
                        ->send();
                } catch (\Throwable $exception) {
                    Notification::make()
                        ->title('No se pudo resolver el despacho')
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public static function simulate(): Action
    {
        return Action::make('simulateShipping')
            ->label('Simular beneficio de despacho')
            ->icon('heroicon-o-calculator')
            ->color('info')
            ->visible(fn (Quote $record): bool => self::canReview($record))
            ->schema([
                TextInput::make('benefit_net')
                    ->label('Beneficio a simular ($)')
                    ->numeric()
                    ->prefix('$')
                    ->minValue(0)
                    ->maxValue(fn (Quote $record): int => max(0, (int) $record->shipping_tariff_net))
                    ->default(0)
                    ->required(),
            ])
            ->action(function (Quote $record, array $data, ShippingApprovalService $service): void {
                $simulation = $service->simulate($record, (int) $data['benefit_net']);

                Notification::make()
                    ->title($simulation['meets_minimum'] ? 'La simulación cumple el mínimo' : 'La simulación no cumple el mínimo')
                    ->body(sprintf(
                        'Despacho cobrado $%s · Contribución $%s (%s%%).',
                        number_format($simulation['charged_net'], 0, ',', '.'),
                        number_format($simulation['contribution_net'], 0, ',', '.'),
                        number_format($simulation['contribution_percent'], 1, ',', '.'),
                    ))
                    ->{$simulation['meets_minimum'] ? 'success' : 'warning'}()
                    ->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('rejectShipping')
            ->label('Rechazar despacho negociable')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Quote $record): bool => self::canReview($record)
                && $record->shipping_status !== ShippingStatus::BeneficioAprobado)
            ->schema([
                Textarea::make('reason')
                    ->label('Motivo del rechazo')
                    ->required()
                    ->minLength(5)
                    ->rows(3),
            ])
            ->action(function (Quote $record, array $data, ShippingApprovalService $service): void {
                try {
                    $service->reject($record, auth()->user(), (string) $data['reason']);

                    Notification::make()
                        ->title('Condición de despacho rechazada')
                        ->body('La cotización no podrá confirmarse hasta una nueva aprobación.')
                        ->success()
                        ->send();
                } catch (\Throwable $exception) {
                    Notification::make()
                        ->title('No se pudo rechazar la condición de despacho')
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    private static function canReview(Quote $record): bool
    {
        return (bool) auth()->user()?->isAdmin()
            && $record->delivery_method === DeliveryMethod::Despacho
            && in_array($record->shipping_status, [
                ShippingStatus::Negociable,
                ShippingStatus::BeneficioRechazado,
                ShippingStatus::BeneficioAprobado,
                ShippingStatus::RevisionRentabilidad,
            ], true);
    }

    private static function context(Quote $record): string
    {
        $snapshot = (array) ($record->shipping_snapshot ?? []);
        $threshold = $snapshot['threshold_net'] ?? null;

        return sprintf(
            'Zona: %s · Tarifa: $%s · Umbral: %s · Contribución actual: $%s',
            $record->shipping_zone_name ?: 'Sin zona',
            number_format((int) $record->shipping_tariff_net, 0, ',', '.'),
            $threshold !== null ? '$'.number_format((int) $threshold, 0, ',', '.') : '—',
            number_format((int) $record->internal_contribution_net, 0, ',', '.'),
        );
    }
}
