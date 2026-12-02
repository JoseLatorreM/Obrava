<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Services\Payment\Contracts\PaymentGateway;
use App\Services\Sii\SiiDteService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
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
                        ])
                        ->required(),
                    Select::make('invoice_status')
                        ->label('Estado facturación DTE')
                        ->options([
                            'pendiente_emision' => 'Pendiente de emisión',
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
                TextColumn::make('payment_status')->label('Pago')->badge(),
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
                Action::make('issueDte')
                    ->label('Emitir DTE SII')
                    ->icon('heroicon-o-document-currency-dollar')
                    ->color('warning')
                    ->visible(fn (Order $record): bool => (bool) config('sii.enabled', false) && $record->invoice_status !== 'emitida')
                    ->schema([
                        Select::make('dte_type')
                            ->label('Tipo de documento electrónico')
                            ->options([
                                33 => '33 · Factura Electrónica (Empresas con RUT)',
                                39 => '39 · Boleta Electrónica (Consumidor final)',
                            ])
                            ->default(fn (Order $record): int => ($record->company_id || $record->customer_rut) ? 33 : 39)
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
