<?php

namespace App\Filament\Resources;

use App\Enums\QuoteStatus;
use App\Enums\ShippingStatus;
use App\Filament\Resources\QuoteResource\Actions\ShippingApprovalActions;
use App\Filament\Resources\QuoteResource\Pages;
use App\Models\Quote;
use App\Services\QuoteWorkflowService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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

class QuoteResource extends Resource
{
    protected static ?string $model = Quote::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Operaciones';

    protected static ?string $modelLabel = 'Cotización';

    protected static ?string $pluralModelLabel = 'Cotizaciones';

    public static function form(Schema $schema): Schema
    {
        $canViewCosts = auth()->user()?->role?->canViewRestrictedCosts() ?? false;

        return $schema->components([
            Section::make('Folio, versión y vigencia')
                ->columns(4)
                ->schema([
                    TextInput::make('number')->label('Folio versión')->disabled(),
                    TextInput::make('version')->label('Versión')->disabled(),
                    Select::make('status')
                        ->label('Estado')
                        ->options(collect(QuoteStatus::cases())->mapWithKeys(fn (QuoteStatus $s): array => [$s->value => $s->label()]))
                        ->required(),
                    DatePicker::make('valid_until')->label('Válida hasta'),
                ]),
            Section::make('Empresa / Cliente')
                ->columns(2)
                ->schema([
                    TextInput::make('business_name')->label('Razón social'),
                    TextInput::make('customer_rut')->label('RUT'),
                    TextInput::make('customer_name')->label('Contacto')->required(),
                    TextInput::make('customer_email')->label('Correo')->email()->required(),
                    TextInput::make('payment_terms')->label('Condición de pago'),
                    TextInput::make('delivery_region')->label('Región entrega'),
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
                    TextInput::make('delivery_commune')->label('Comuna de entrega')->disabled(),
                    TextInput::make('shipping_tariff_net')->label('Tarifa ($ neto)')->numeric()->prefix('$')->disabled(),
                    TextInput::make('shipping_benefit_net')->label('Beneficio aprobado ($)')->numeric()->prefix('$')->disabled(),
                    TextInput::make('shipping_cost_net')->label('Costo logístico ($ neto)')->numeric()->prefix('$')->disabled(),
                ]),
            Section::make('Totales comerciales e internos')
                ->columns(3)
                ->schema([
                    TextInput::make('subtotal')->label('Subtotal neto ($)')->numeric()->prefix('$')->disabled(),
                    TextInput::make('shipping_cost')->label('Despacho cobrado neto ($)')->numeric()->prefix('$')->disabled(),
                    TextInput::make('total')->label('Total bruto ($)')->numeric()->prefix('$')->disabled(),
                    TextInput::make('internal_cost_net')
                        ->label('Costo neto mercadería ($)')
                        ->numeric()
                        ->prefix('$')
                        ->disabled()
                        ->visible($canViewCosts),
                    TextInput::make('internal_contribution_net')
                        ->label('Contribución real neta ($)')
                        ->numeric()
                        ->prefix('$')
                        ->disabled()
                        ->visible($canViewCosts),
                    TextInput::make('internal_contribution_percent')
                        ->label('Contribución real (%)')
                        ->suffix('%')
                        ->disabled()
                        ->visible($canViewCosts),
                    Textarea::make('admin_notes')->label('Notas internas')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $canViewCosts = auth()->user()?->role?->canViewRestrictedCosts() ?? false;

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('Folio')->searchable()->sortable(),
                TextColumn::make('version')->label('Ver.')->formatStateUsing(fn (int $state): string => "V{$state}"),
                TextColumn::make('business_name')->label('Empresa')->placeholder('Particular')->searchable(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (QuoteStatus $state): string => $state->label())
                    ->color(fn (QuoteStatus $state): string => $state->color()),
                TextColumn::make('shipping_status')
                    ->label('Despacho')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof ShippingStatus
                        ? $state->label()
                        : (ShippingStatus::tryFrom((string) $state)?->label() ?? '—'))
                    ->color(fn ($state): string => $state instanceof ShippingStatus
                        ? $state->color()
                        : (ShippingStatus::tryFrom((string) $state)?->color() ?? 'gray')),
                TextColumn::make('semaphore')
                    ->label('Semáforo SLA')
                    ->state(fn (Quote $record): string => strtoupper($record->commercialSemaphore()))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'VERDE' => 'success',
                        'AMARILLO' => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn (int $state): string => '$'.number_format($state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('internal_contribution_net')
                    ->label('Contribución')
                    ->formatStateUsing(fn (?int $state): string => $state !== null ? '$'.number_format($state, 0, ',', '.') : '—')
                    ->visible($canViewCosts),
                TextColumn::make('created_at')->label('Emitida')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(collect(QuoteStatus::cases())->mapWithKeys(fn (QuoteStatus $s): array => [$s->value => $s->label()])),
            ])
            ->recordActions([
                Action::make('pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Quote $record): string => route('admin.cotizaciones.pdf', $record))
                    ->openUrlInNewTab(),
                ShippingApprovalActions::resolve(),
                ShippingApprovalActions::approve(),
                ShippingApprovalActions::simulate(),
                ShippingApprovalActions::reject(),
                Action::make('approveOrder')
                    ->label('Aprobar y crear orden')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Quote $record): bool => $record->isAcceptable())
                    ->requiresConfirmation()
                    ->action(function (Quote $record): void {
                        $res = app(QuoteWorkflowService::class)->approveAndCreateOrder($record, auth()->user());
                        if (! $res['ok']) {
                            Notification::make()->title($res['message'])->danger()->send();

                            return;
                        }
                        Notification::make()->title($res['message'])->success()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuotes::route('/'),
            'edit' => Pages\EditQuote::route('/{record}/edit'),
        ];
    }
}
