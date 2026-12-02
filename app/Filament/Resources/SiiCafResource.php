<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\SiiCafResource\Pages;
use App\Models\SiiCaf;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class SiiCafResource extends Resource
{
    protected static ?string $model = SiiCaf::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static string|UnitEnum|null $navigationGroup = 'Facturación SII';

    protected static ?string $modelLabel = 'Rango de Folios CAF';

    protected static ?string $pluralModelLabel = 'Folios CAF SII';

    public static function canAccess(): bool
    {
        return (bool) config('sii.enabled', false)
            && in_array(auth()->user()?->role, [UserRole::Admin, UserRole::Finanzas, UserRole::Supervisor], true);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('environment')->label('Ambiente')->badge(),
                TextColumn::make('dte_type')
                    ->label('Tipo DTE')
                    ->formatStateUsing(fn (int $state, SiiCaf $record): string => $record->dteTypeLabel()),
                TextColumn::make('rut_emisor')->label('RUT Emisor'),
                TextColumn::make('folio_range')
                    ->label('Rango autorizado')
                    ->state(fn (SiiCaf $record): string => "{$record->folio_desde} – {$record->folio_hasta}"),
                TextColumn::make('next_folio')->label('Próximo folio'),
                TextColumn::make('remaining')
                    ->label('Disponibles')
                    ->state(fn (SiiCaf $record): int => $record->remainingFolios())
                    ->badge()
                    ->color(fn (int $state): string => $state > 10 ? 'success' : ($state > 0 ? 'warning' : 'danger')),
                TextColumn::make('expires_date')->label('Vence')->date('d/m/Y')->placeholder('Sin vencimiento'),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSiiCafs::route('/'),
        ];
    }
}
