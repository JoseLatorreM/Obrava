<?php

namespace App\Filament\Resources;

use App\Enums\OfferStockStatus;
use App\Filament\Resources\SupplierOfferResource\Pages;
use App\Models\SupplierOffer;
use App\Services\SupplierImportPipeline;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class SupplierOfferResource extends Resource
{
    protected static ?string $model = SupplierOffer::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-currency-dollar';

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?string $modelLabel = 'Oferta de proveedor';

    protected static ?string $pluralModelLabel = 'Ofertas de proveedor';

    public static function canAccess(): bool
    {
        return auth()->user()?->role?->canViewRestrictedCosts() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Vínculo proveedor → producto maestro')
                ->columns(3)
                ->schema([
                    Select::make('supplier_id')
                        ->label('Proveedor')
                        ->relationship('supplier', 'name')
                        ->required(),
                    Select::make('product_id')
                        ->label('Producto maestro OBRAVA')
                        ->relationship('product', 'name')
                        ->searchable()
                        ->preload(),
                    TextInput::make('external_sku')->label('SKU proveedor')->required(),
                    TextInput::make('external_name')->label('Descripción proveedor')->required()->columnSpan(2),
                    TextInput::make('unit')->label('Unidad')->default('unidad')->required(),
                    TextInput::make('brand_name')->label('Marca informada'),
                    TextInput::make('mpn')->label('MPN'),
                    TextInput::make('gtin')->label('GTIN / EAN'),
                ]),
            Section::make('Costo neto privado, stock y TTL')
                ->columns(4)
                ->schema([
                    TextInput::make('net_cost')
                        ->label('Costo neto compra ($)')
                        ->numeric()
                        ->prefix('$')
                        ->required(),
                    TextInput::make('stock_qty')
                        ->label('Stock informado')
                        ->numeric(),
                    Select::make('stock_status')
                        ->label('Estado stock')
                        ->options(collect(OfferStockStatus::cases())->mapWithKeys(fn (OfferStockStatus $s): array => [$s->value => $s->label()]))
                        ->required(),
                    TextInput::make('lead_time_days')
                        ->label('Lead time (días hábiles)')
                        ->numeric()
                        ->default(1),
                    TextInput::make('moq')->label('MOQ')->numeric()->default(1),
                    DateTimePicker::make('expires_at')->label('Vence (TTL)')->required(),
                    Toggle::make('is_active')->label('Oferta activa')->default(true),
                    Toggle::make('needs_review')->label('Requiere revisión (homologación)'),
                    TextInput::make('review_reason')->label('Motivo de revisión')->columnSpanFull(),
                ]),
            Section::make('Dimensiones del bulto y logística de despacho')
                ->columns(4)
                ->schema([
                    TextInput::make('weight_kg')->label('Peso bruto (kg)')->numeric()->step('0.01'),
                    TextInput::make('length_cm')->label('Largo (cm)')->numeric()->step('0.1'),
                    TextInput::make('width_cm')->label('Ancho (cm)')->numeric()->step('0.1'),
                    TextInput::make('height_cm')->label('Alto (cm)')->numeric()->step('0.1'),
                    TextInput::make('origin_region')->label('Región retiro'),
                    TextInput::make('origin_commune')->label('Comuna retiro'),
                    TextInput::make('origin_address')->label('Dirección retiro (privada)')->columnSpan(2),
                    Toggle::make('is_fragile')->label('Frágil'),
                    Toggle::make('is_hazardous')->label('Carga peligrosa'),
                    Toggle::make('is_stackable')->label('Apilable')->default(true),
                    Toggle::make('requires_pallet_or_crane')->label('Pallet / grúa'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('supplier.name')->label('Proveedor')->sortable(),
                TextColumn::make('external_sku')->label('SKU Prov.')->searchable(),
                TextColumn::make('product.obrava_sku')->label('SKU OBRAVA')->placeholder('Sin vincular'),
                TextColumn::make('unit')->label('Unidad'),
                TextColumn::make('net_cost')
                    ->label('Costo neto (privado)')
                    ->formatStateUsing(fn (int $state): string => '$'.number_format($state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('stock_qty')->label('Stock'),
                TextColumn::make('expires_at')
                    ->label('Vigencia TTL')
                    ->dateTime('d/m/Y H:i')
                    ->color(fn (SupplierOffer $record): string => $record->isExpired() ? 'danger' : 'success'),
                IconColumn::make('needs_review')->label('Revisión')->boolean(),
            ])
            ->filters([
                SelectFilter::make('supplier_id')->label('Proveedor')->relationship('supplier', 'name'),
                TernaryFilter::make('needs_review')->label('Con conflicto homologación'),
            ])
            ->recordActions([
                Action::make('approveOffer')
                    ->label('Aprobar y publicar')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (SupplierOffer $record): bool => $record->needs_review)
                    ->requiresConfirmation()
                    ->action(function (SupplierOffer $record): void {
                        $record->update([
                            'needs_review' => false,
                            'review_reason' => null,
                            'is_active' => true,
                        ]);

                        if ($record->product) {
                            app(SupplierImportPipeline::class)->refreshMasterPublishedSnapshot($record->product);
                        }

                        Notification::make()->title("Oferta {$record->external_sku} aprobada")->success()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSupplierOffers::route('/'),
            'create' => Pages\CreateSupplierOffer::route('/create'),
            'edit' => Pages\EditSupplierOffer::route('/{record}/edit'),
        ];
    }
}
