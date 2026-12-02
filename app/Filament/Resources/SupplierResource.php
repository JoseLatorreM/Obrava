<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupplierResource\Pages;
use App\Models\Supplier;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?string $modelLabel = 'Proveedor';

    protected static ?string $pluralModelLabel = 'Proveedores';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identificación y acuerdo comercial / técnico')
                ->columns(3)
                ->schema([
                    TextInput::make('code')->label('Código proveedor')->required()->maxLength(40),
                    TextInput::make('name')->label('Nombre proveedor')->required()->maxLength(160),
                    TextInput::make('rut_norm')->label('RUT proveedor'),
                    Select::make('commercial_status')
                        ->label('Estado acuerdo comercial')
                        ->options([
                            'en_evaluacion' => 'En evaluación',
                            'activo' => 'Acuerdo vigente',
                            'suspendido' => 'Suspendido',
                        ])
                        ->required(),
                    Select::make('technical_status')
                        ->label('Estado conector técnico')
                        ->options([
                            'pendiente_evaluacion' => 'Pendiente de evaluación técnica',
                            'fixture_pruebas' => 'Fixture de pruebas homologado',
                            'api_activa' => 'API activa',
                            'planilla_manual' => 'Carga por planilla',
                        ])
                        ->required(),
                    TextInput::make('connector_driver')
                        ->label('Driver / conector')
                        ->default('manual_csv'),
                    TextInput::make('ttl_minutes')
                        ->label('TTL vigencia oferta (minutos)')
                        ->numeric()
                        ->default(1440)
                        ->required(),
                    TextInput::make('stock_buffer')
                        ->label('Buffer de seguridad stock (unidades)')
                        ->numeric()
                        ->default(0)
                        ->required(),
                    TextInput::make('pickup_cost_net')
                        ->label('Costo retiro proveedor neto ($)')
                        ->numeric()
                        ->default(0)
                        ->prefix('$'),
                    Toggle::make('is_authorized_for_publication')
                        ->label('Autorizado para publicación')
                        ->helperText('Prohibido publicar catálogos sin autorización expresa.'),
                    Toggle::make('is_active')
                        ->label('Proveedor activo'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Código')->searchable()->sortable(),
                TextColumn::make('name')->label('Proveedor')->searchable()->sortable(),
                TextColumn::make('commercial_status')->label('Estado comercial')->badge(),
                TextColumn::make('technical_status')->label('Estado técnico')->badge(),
                TextColumn::make('ttl_minutes')->label('TTL (min)'),
                TextColumn::make('offers_count')->counts('offers')->label('Ofertas'),
                IconColumn::make('is_authorized_for_publication')->label('Autorizado')->boolean(),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSuppliers::route('/'),
            'create' => Pages\CreateSupplier::route('/create'),
            'edit' => Pages\EditSupplier::route('/{record}/edit'),
        ];
    }
}
