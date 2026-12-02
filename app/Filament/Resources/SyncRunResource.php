<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SyncRunResource\Pages;
use App\Models\SyncRun;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SyncRunResource extends Resource
{
    protected static ?string $model = SyncRun::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Integraciones API';

    protected static ?string $modelLabel = 'Ejecución de sincronización';

    protected static ?string $pluralModelLabel = 'Historial de sincronizaciones';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('apiSource.name')->label('Fuente API')->searchable(),
                TextColumn::make('type')->label('Tipo')->badge(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'failed' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('message')->label('Resultado')->limit(70)->wrap(),
                TextColumn::make('started_at')->label('Inicio')->dateTime('d/m/Y H:i:s'),
                TextColumn::make('finished_at')->label('Término')->dateTime('d/m/Y H:i:s'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSyncRuns::route('/'),
        ];
    }
}
