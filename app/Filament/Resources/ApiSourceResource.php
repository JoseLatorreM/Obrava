<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ApiSourceResource\Pages;
use App\Models\ApiSource;
use App\Services\ProductSync\ConnectorFactory;
use App\Services\ProductSync\ProductSyncService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ApiSourceResource extends Resource
{
    protected static ?string $model = ApiSource::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';

    protected static string|UnitEnum|null $navigationGroup = 'Integraciones API';

    protected static ?string $modelLabel = 'Fuente API';

    protected static ?string $pluralModelLabel = 'Fuentes API';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Conexión')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('Nombre')->required(),
                    Select::make('driver')
                        ->label('Conector')
                        ->options([
                            'mock' => 'Mock (Catálogo de prueba OBRAVA)',
                            'rest' => 'REST / JSON genérico',
                        ])
                        ->required()
                        ->default('rest'),
                    TextInput::make('base_url')
                        ->label('URL base de la API')
                        ->url()
                        ->placeholder('https://api.proveedor.cl/v1'),
                    Select::make('auth_type')
                        ->label('Autenticación')
                        ->options([
                            'none' => 'Sin autenticación',
                            'bearer' => 'Bearer Token',
                            'api_key' => 'API Key (Header)',
                            'basic' => 'Basic Auth',
                        ])
                        ->default('none'),
                    Toggle::make('is_active')->label('Activa')->default(true),
                ]),
            Section::make('Credenciales (cifradas)')
                ->schema([
                    KeyValue::make('credentials')
                        ->label('Credenciales')
                        ->keyLabel('Clave (token / api_key / header / username / password)')
                        ->valueLabel('Valor'),
                ]),
            Section::make('Mapeo y configuración')
                ->description('Define endpoints, rutas JSON y reglas de precio (price_includes_tax, tax_rate, margin_percent).')
                ->schema([
                    KeyValue::make('settings')
                        ->label('Parámetros')
                        ->keyLabel('Parámetro')
                        ->valueLabel('Valor'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Fuente')->searchable(),
                TextColumn::make('driver')->label('Conector')->badge(),
                TextColumn::make('base_url')->label('URL')->placeholder('Local (Mock)'),
                IconColumn::make('is_active')->label('Activa')->boolean(),
                TextColumn::make('last_catalog_sync_at')->label('Últ. catálogo')->since()->placeholder('Nunca'),
                TextColumn::make('last_stock_sync_at')->label('Últ. stock')->since()->placeholder('Nunca'),
            ])
            ->recordActions([
                Action::make('test')
                    ->label('Probar')
                    ->icon('heroicon-o-signal')
                    ->action(function (ApiSource $record): void {
                        $result = app(ConnectorFactory::class)->make($record)->testConnection();
                        Notification::make()
                            ->title($result['ok'] ? 'Conexión exitosa' : 'Error de conexión')
                            ->body($result['message'])
                            ->{$result['ok'] ? 'success' : 'danger'}()
                            ->send();
                    }),
                Action::make('syncCatalog')
                    ->label('Sincronizar catálogo')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (ApiSource $record): void {
                        $run = app(ProductSyncService::class)->syncCatalog($record);
                        Notification::make()
                            ->title($run->status === 'completed' ? 'Sincronización completada' : 'Error al sincronizar')
                            ->body((string) $run->message)
                            ->{$run->status === 'completed' ? 'success' : 'danger'}()
                            ->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListApiSources::route('/'),
            'create' => Pages\CreateApiSource::route('/create'),
            'edit' => Pages\EditApiSource::route('/{record}/edit'),
        ];
    }
}
