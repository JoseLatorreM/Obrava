<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShippingZoneResource\Pages;
use App\Models\ShippingZone;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ShippingZoneResource extends Resource
{
    protected static ?string $model = ShippingZone::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static string|UnitEnum|null $navigationGroup = 'Reglas Comerciales';

    protected static ?string $modelLabel = 'Zona de despacho';

    protected static ?string $pluralModelLabel = 'Zonas de despacho';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Zona y cobertura')
                ->columns(2)
                ->schema([
                    Select::make('code')
                        ->label('Tipo de zona')
                        ->options([
                            ShippingZone::CODE_RM_STANDARD => 'RM estándar',
                            ShippingZone::CODE_RM_EXTENDED => 'RM extendida',
                            ShippingZone::CODE_REST => 'Resto / servicio especial',
                        ])
                        ->required(),
                    TextInput::make('name')
                        ->label('Nombre visible')
                        ->required()
                        ->maxLength(120),
                    TextInput::make('region')
                        ->label('Región')
                        ->helperText('Usa RM para la Región Metropolitana. Déjalo vacío para la zona “resto”.')
                        ->maxLength(60),
                    TagsInput::make('communes')
                        ->label('Comunas de la zona extendida')
                        ->helperText('Ej. Tiltil. Solo aplica a RM extendida; se compara sin tildes ni mayúsculas.')
                        ->visible(fn (Get $get): bool => $get('code') === ShippingZone::CODE_RM_EXTENDED)
                        ->columnSpanFull(),
                    Toggle::make('is_covered')
                        ->label('Cobertura validada')
                        ->helperText('Si se desactiva, toda cotización de la zona queda PENDIENTE_DESPACHO.'),
                    Toggle::make('is_active')
                        ->label('Zona activa')
                        ->default(true),
                ]),
            Section::make('Umbral y tarifa (Rev 1.2)')
                ->description('El umbral solo marca la condición como NEGOCIABLE; el despacho se cobra por defecto y el cargo se mantiene hasta aprobación de Dirección.')
                ->columns(3)
                ->schema([
                    TextInput::make('threshold_net')
                        ->label('Umbral neto ($)')
                        ->numeric()
                        ->prefix('$')
                        ->helperText('Comparación estricta (>). Vacío = sin condición negociable.'),
                    TextInput::make('tariff_net')
                        ->label('Tarifa al cliente ($ neto)')
                        ->numeric()
                        ->prefix('$')
                        ->required(fn (Get $get): bool => ! (bool) $get('requires_quote'))
                        ->minValue(1),
                    TextInput::make('cost_net')
                        ->label('Costo logístico ($ neto)')
                        ->numeric()
                        ->prefix('$')
                        ->required(fn (Get $get): bool => ! (bool) $get('requires_quote'))
                        ->minValue(1)
                        ->helperText('Costo real del transportista. Si falta, la cotización queda pendiente.'),
                    Toggle::make('requires_quote')
                        ->label('Requiere cotización manual')
                        ->helperText('Para resto de Chile y servicios especiales.'),
                    TextInput::make('sort_order')
                        ->label('Orden')
                        ->numeric()
                        ->default(10),
                    Textarea::make('notes')
                        ->label('Notas internas')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->label('Zona')->searchable(),
                TextColumn::make('code')->label('Tipo')->badge(),
                TextColumn::make('region')->label('Región')->placeholder('Todas'),
                TextColumn::make('threshold_net')
                    ->label('Umbral')
                    ->formatStateUsing(fn (?int $state): string => $state !== null ? '$'.number_format($state, 0, ',', '.') : '—'),
                TextColumn::make('tariff_net')
                    ->label('Tarifa')
                    ->formatStateUsing(fn (?int $state): string => $state !== null ? '$'.number_format($state, 0, ',', '.') : '—'),
                TextColumn::make('cost_net')
                    ->label('Costo')
                    ->formatStateUsing(fn (?int $state): string => $state !== null ? '$'.number_format($state, 0, ',', '.') : '—'),
                IconColumn::make('is_covered')->label('Cobertura')->boolean(),
                IconColumn::make('is_active')->label('Activa')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShippingZones::route('/'),
            'create' => Pages\CreateShippingZone::route('/create'),
            'edit' => Pages\EditShippingZone::route('/{record}/edit'),
        ];
    }
}
