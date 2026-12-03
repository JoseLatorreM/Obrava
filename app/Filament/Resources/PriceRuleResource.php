<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PriceRuleResource\Pages;
use App\Models\PriceRule;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PriceRuleResource extends Resource
{
    protected static ?string $model = PriceRule::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calculator';

    protected static string|UnitEnum|null $navigationGroup = 'Reglas Comerciales';

    protected static ?string $modelLabel = 'Regla de precio';

    protected static ?string $pluralModelLabel = 'Reglas de precio';

    public static function canAccess(): bool
    {
        return auth()->user()?->role?->canViewRestrictedCosts() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Alcance y precedencia determinística P = C / (1 - m)')
                ->columns(3)
                ->schema([
                    TextInput::make('name')->label('Nombre de regla')->required()->columnSpan(2),
                    TextInput::make('version')->label('Versión')->numeric()->default(1)->required(),
                    Select::make('scope_type')
                        ->label('Nivel de precedencia')
                        ->options([
                            'company_product' => '1. Acuerdo Empresa + SKU',
                            'product' => '2. Producto maestro (SKU)',
                            'category_supplier' => '3. Categoría + Proveedor',
                            'category' => '4. Categoría',
                            'supplier' => '5. Proveedor',
                            'global' => '6. Regla global base',
                        ])
                        ->default('global')
                        ->required(),
                    Select::make('company_id')->label('Empresa')->relationship('company', 'business_name')->searchable()->preload(),
                    Select::make('product_id')->label('Producto maestro')->relationship('product', 'name')->searchable()->preload(),
                    Select::make('category_id')->label('Categoría')->relationship('category', 'name')->searchable()->preload(),
                    Select::make('supplier_id')->label('Proveedor')->relationship('supplier', 'name')->searchable()->preload(),
                    TextInput::make('priority')->label('Prioridad desempate (menor = mayor prioridad)')->numeric()->default(100),
                ]),
            Section::make('Parámetros de margen, descuento y vigencia')
                ->columns(3)
                ->schema([
                    TextInput::make('target_margin_percent')
                        ->label('Margen objetivo m (%)')
                        ->numeric()
                        ->suffix('%')
                        ->default(30)
                        ->required(),
                    TextInput::make('discount_percent')
                        ->label('Descuento comercial (%)')
                        ->numeric()
                        ->suffix('%')
                        ->default(0),
                    TextInput::make('min_qty')
                        ->label('Cantidad mínima tramo')
                        ->numeric()
                        ->default(1)
                        ->required(),
                    DateTimePicker::make('valid_from')->label('Vigente desde'),
                    DateTimePicker::make('valid_until')->label('Vigente hasta'),
                    Toggle::make('is_active')->label('Regla activa')->default(true),
                    Textarea::make('change_reason')
                        ->label('Motivo de creación / cambio (auditoría)')
                        ->required()
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Regla')->searchable(),
                TextColumn::make('scope_type')->label('Alcance')->badge(),
                TextColumn::make('target_margin_percent')->label('Margen m')->formatStateUsing(fn (float $state): string => "{$state}%"),
                TextColumn::make('discount_percent')->label('Desc.')->formatStateUsing(fn (float $state): string => "{$state}%"),
                TextColumn::make('min_qty')->label('Cant. mín.'),
                TextColumn::make('version')->label('Ver.'),
                IconColumn::make('is_active')->label('Activa')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPriceRules::route('/'),
            'create' => Pages\CreatePriceRule::route('/create'),
            'edit' => Pages\EditPriceRule::route('/{record}/edit'),
        ];
    }
}
