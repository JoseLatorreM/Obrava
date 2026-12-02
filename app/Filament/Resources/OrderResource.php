<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Enums\ShippingStatus;
use App\Filament\Resources\OrderResource\Actions\BankTransferActions;
use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Rules\ValidRut;
use App\Services\OrderConfirmationService;
use App\Services\Payment\Contracts\PaymentGateway;
use App\Services\Sii\SiiDteService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static string|UnitEnum|null $navigationGroup = 'Operaciones';

    protected static ?string $modelLabel = 'Orden';

    protected static ?string $pluralModelLabel = 'Órdenes';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Estados independientes (operación, pago y facturación)')
                ->columns(3)
                ->schema([
                    TextInput::make('number')->label('Número OBRAVA')->disabled(),
                    TextInput::make('client_po_number')->label('OC Cliente'),
                    Select::make('status')
                        ->label('Estado operativo')
                        ->options(collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $s): array => [$s->value => $s->label()]))
                        ->required(),
                    Select::make('payment_status')
                        ->label('Estado de pago')
                        ->options([
                            'pendiente' => 'Pendiente',
                            'verificando_transferencia' => 'Verificando transferencia',
                            'credito_aprobado' => 'Crédito comercial aprobado',
                            'pagado' => 'Pagado',
                            'rechazado' => 'Rechazado',
                            'reembolsado' => 'Reembolsado',
                        ])
                        ->required(),
                    Select::make('invoice_status')
                        ->label('Estado facturación DTE')
                        ->options([
                            'pendiente_emision' => 'Pendiente de emisión',
                            'guia_emitida' => 'Guía de despacho emitida',
                            'emitida' => 'Factura emitida',
                            'nota_credito' => 'Con nota de crédito',
                        ])
                        ->required(),
                ]),
            Section::make('Empresa / Cliente')
                ->columns(2)
                ->schema([
                    TextInput::make('business_name')->label('Razón social')->disabled(),
                    TextInput::make('customer_rut')->label('RUT')->disabled(),
                    TextInput::make('customer_name')->label('Contacto')->disabled(),
                    TextInput::make('customer_email')->label('Correo')->disabled(),
                ]),
            Section::make('Notas operativas')
                ->schema([
                    Textarea::make('notes')->label('Notas del cliente')->disabled(),
                    Textarea::make('admin_notes')->label('Notas internas OBRAVA')->rows(3),
                ]),
            Section::make('Despacho · Rev 1.2')
                ->columns(3)
                ->schema([
                    TextInput::make('shipping_zone_name')->label('Zona')->disabled(),
                    TextInput::make('shipping_status')
                        ->label('Condición')
                        ->formatStateUsing(fn ($state): string => $state instanceof ShippingStatus
                            ? $state->label()
                            : (ShippingStatus::tryFrom((string) $state)?->label() ?? '—'))
                        ->disabled(),
                    TextInput::make('delivery_commune')->label('Comuna')->disabled(),
                    TextInput::make('shipping_tariff_net')->label('Tarifa ($ neto)')->numeric()->prefix('$')->disabled(),
                    TextInput::make('shipping_benefit_net')->label('Beneficio ($)')->numeric()->prefix('$')->disabled(),
                    TextInput::make('shipping_cost_net')->label('Costo logístico ($ neto)')->numeric()->prefix('$')->disabled(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('N° Orden')->searchable()->sortable(),
                TextColumn::make('client_po_number')->label('OC Cliente')->placeholder('—')->searchable(),
                TextColumn::make('business_name')->label('Empresa')->placeholder('Particular')->searchable(),
                TextColumn::make('status')
                    ->label('Operación')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                    ->color(fn (OrderStatus $state): string => $state->color()),
                TextColumn::make('payment_status')
                    ->label('Pago')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'pendiente' => 'Pendiente',
                        'verificando_transferencia' => 'Verificando transferencia',
                        'credito_aprobado' => 'Crédito aprobado',
                        'pagado' => 'Pagado',
                        'rechazado' => 'Rechazado',
                        'reembolsado' => 'Reembolsado',
                        default => ucfirst(str_replace('_', ' ', (string) $state)),
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'pagado' => 'success',
                        'verificando_transferencia', 'pendiente' => 'warning',
                        'credito_aprobado' => 'info',
                        'rechazado', 'reembolsado' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('shipping_status')
                    ->label('Despacho')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof ShippingStatus
                        ? $state->label()
                        : (ShippingStatus::tryFrom((string) $state)?->label() ?? '—'))
                    ->color(fn ($state): string => $state instanceof ShippingStatus
                        ? $state->color()
                        : (ShippingStatus::tryFrom((string) $state)?->color() ?? 'gray')),
                TextColumn::make('invoice_status')->label('DTE')->badge(),
                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn (int $state): string => '$'.number_format($state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado operativo')
                    ->options(collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $s): array => [$s->value => $s->label()])),
            ])
            ->recordActions([
                BankTransferActions::confirm(),
                BankTransferActions::reject(),
                BankTransferActions::viewReceipt(),
                Action::make('issueGuide')
                    ->label('Emitir Guía de Despacho (52)')
                    ->icon('heroicon-o-truck')
                    ->color('info')
                    ->visible(fn (Order $record): bool => (bool) config('sii.enabled', false)
                        && (bool) auth()->user()?->role?->canManageDte()
                        && ! in_array($record->invoice_status, ['emitida', 'nota_credito'], true)
                        && ! $record->invoiceRefs()
                            ->where('dte_type', 52)
                            ->whereNotIn('sii_status', ['anulado_nc', 'rechazado_sii', 'error_envio'])
                            ->exists())
                    ->schema([
                        Select::make('ind_traslado')
                            ->label('Tipo de traslado')
                            ->options([
                                1 => '1 · Operación constituye venta',
                                2 => '2 · Venta por efectuar',
                                3 => '3 · Consignación',
                                4 => '4 · Promoción o donación',
                                5 => '5 · Traslado interno',
                                6 => '6 · Otros traslados que no constituyen venta',
                                7 => '7 · Guía de devolución',
                            ])
                            ->default(1)
                            ->required(),
                        Select::make('tipo_despacho')
                            ->label('Responsable del despacho')
                            ->options([
                                1 => '1 · Por cuenta del comprador',
                                2 => '2 · Emisor a instalaciones del comprador',
                                3 => '3 · Emisor a otras instalaciones',
                            ])
                            ->default(2)
                            ->required(),
                        TextInput::make('patente')
                            ->label('Patente del vehículo')
                            ->maxLength(8)
                            ->required(fn (Get $get): bool => (int) $get('tipo_despacho') !== 1),
                        TextInput::make('rut_trans')
                            ->label('RUT transportista')
                            ->rules([new ValidRut])
                            ->default(fn (): string => app(SiiDteService::class)->activeEmitter()->rut_emisor)
                            ->helperText('Si el transporte es propio, usa el RUT de OBRAVA.'),
                        TextInput::make('rut_chofer')
                            ->label('RUT del chofer')
                            ->rules([new ValidRut])
                            ->required(fn (Get $get): bool => (int) $get('tipo_despacho') !== 1),
                        TextInput::make('nombre_chofer')
                            ->label('Nombre del chofer')
                            ->maxLength(30)
                            ->required(fn (Get $get): bool => (int) $get('tipo_despacho') !== 1),
                        DatePicker::make('fecha_salida')
                            ->label('Fecha de salida'),
                        TimePicker::make('hora_salida')
                            ->label('Hora de salida'),
                        TextInput::make('dir_dest')
                            ->label('Dirección de destino')
                            ->maxLength(70)
                            ->default(function (Order $record): string {
                                $shipping = is_array($record->shipping_address) ? $record->shipping_address : [];
                                $street = trim(($shipping['street'] ?? '').' '.($shipping['number'] ?? ''));

                                return $street !== '' ? $street : (string) ($record->company?->billing_address ?? '');
                            })
                            ->required(),
                        TextInput::make('cmna_dest')
                            ->label('Comuna de destino')
                            ->maxLength(20)
                            ->default(fn (Order $record): string => (string) (
                                (is_array($record->shipping_address) ? ($record->shipping_address['commune'] ?? '') : '')
                                ?: ($record->company?->commune ?? '')
                            ))
                            ->required(),
                        TextInput::make('ciudad_dest')
                            ->label('Ciudad de destino')
                            ->maxLength(20)
                            ->default(fn (Order $record): string => (string) (
                                (is_array($record->shipping_address) ? ($record->shipping_address['commune'] ?? '') : '')
                                ?: ($record->company?->commune ?? '')
                            )),
                    ])
                    ->action(function (Order $record, array $data, SiiDteService $sii): void {
                        try {
                            $guide = $sii->issueGuide($record, $data, auth()->id());
                            Notification::make()
                                ->title("Guía de Despacho DTE 52 Folio {$guide->folio} emitida")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('No se pudo emitir la guía de despacho')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('confirmCredit')
                    ->label('Confirmar y facturar')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Order $record): bool => (bool) auth()->user()?->role?->canManageDte()
                        && $record->payment_status === 'credito_aprobado'
                        && in_array($record->status, [OrderStatus::PendienteValidacion, OrderStatus::Confirmado], true)
                        && ! $record->invoiceRefs()
                            ->whereIn('dte_type', [33, 34])
                            ->whereNotIn('sii_status', ['anulado_nc', 'rechazado_sii', 'error_envio'])
                            ->exists())
                    ->schema([
                        Toggle::make('issue_invoice')
                            ->label('Emitir Factura Electrónica 33 al confirmar')
                            ->default(true),
                    ])
                    ->action(function (Order $record, array $data, OrderConfirmationService $service): void {
                        try {
                            $result = $service->confirm($record, auth()->id(), (bool) ($data['issue_invoice'] ?? false));

                            if ($result['invoice']) {
                                Notification::make()
                                    ->title("Orden confirmada y DTE 33 Folio {$result['invoice']->folio} emitido")
                                    ->success()
                                    ->send();
                            } elseif ($result['invoice_error']) {
                                Notification::make()
                                    ->title('Orden confirmada, pero no se pudo emitir la factura')
                                    ->body($result['invoice_error'])
                                    ->warning()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title("Orden {$result['order']->number} confirmada")
                                    ->body('No se emitió factura en este paso.')
                                    ->success()
                                    ->send();
                            }
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('No se pudo confirmar la orden')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('issueDte')
                    ->label('Emitir DTE SII')
                    ->icon('heroicon-o-document-currency-dollar')
                    ->color('warning')
                    ->visible(fn (Order $record): bool => (bool) config('sii.enabled', false)
                        && (bool) auth()->user()?->role?->canManageDte()
                        && (
                            $record->payment_status === 'pagado'
                            || ($record->payment_status === 'credito_aprobado' && in_array($record->status, [OrderStatus::Confirmado, OrderStatus::Pagado], true))
                        )
                        && ! in_array($record->status, [OrderStatus::Cancelado, OrderStatus::Rechazado], true)
                        && ! $record->invoiceRefs()
                            ->whereIn('dte_type', [33, 34])
                            ->whereNotIn('sii_status', ['anulado_nc', 'rechazado_sii', 'error_envio'])
                            ->exists())
                    ->schema([
                        Select::make('dte_type')
                            ->label('Tipo de documento electrónico')
                            ->options([
                                33 => '33 · Factura Electrónica (Empresa)',
                            ])
                            ->default(33)
                            ->required(),
                    ])
                    ->action(function (Order $record, array $data, SiiDteService $sii): void {
                        try {
                            $inv = $sii->issueFromOrder($record, (int) $data['dte_type'], auth()->id());
                            Notification::make()
                                ->title("DTE {$inv->dte_type} Folio {$inv->folio} emitido y firmado")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('No se pudo emitir DTE')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('refundWebpay')
                    ->label('Reversar Webpay')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('danger')
                    ->visible(fn (Order $record): bool => (bool) config('transbank.enabled', false) && $record->payments()->where('status', 'approved')->exists())
                    ->requiresConfirmation()
                    ->action(function (Order $record, PaymentGateway $gateway): void {
                        $payment = $record->payments()->where('status', 'approved')->latest()->first();
                        if (! $payment || ! $payment->token) {
                            return;
                        }

                        try {
                            $res = $gateway->refundTransaction($payment->token, $payment->amount);
                            $payment->update(['status' => 'refunded']);
                            $record->update(['payment_status' => 'reembolsado', 'status' => OrderStatus::Cancelado]);

                            Notification::make()
                                ->title("Webpay reversado ({$res['type']})")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al reversar en Webpay')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
