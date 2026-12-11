<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\SupplierImportBatchResource\Pages;
use App\Jobs\ImportSegmaCatalogJob;
use App\Jobs\ProposeTaxonomyJob;
use App\Models\SupplierImportBatch;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SupplierImportBatchResource extends Resource
{
    protected static ?string $model = SupplierImportBatch::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?string $modelLabel = 'Importación de proveedor';

    protected static ?string $pluralModelLabel = 'Importaciones de proveedor';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('supplier.name')->label('Proveedor')->badge(),
                TextColumn::make('filename')->label('Archivo')->limit(35),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'failed' => 'danger',
                        'running' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('valid_rows')->label('Válidas'),
                TextColumn::make('rejected_rows')->label('Rechazadas'),
                TextColumn::make('imported_products')->label('Productos'),
                TextColumn::make('media_count')->label('Adjuntos'),
                TextColumn::make('imported_at')->label('Importado')->since()->placeholder('Pendiente'),
            ])
            ->defaultSort('id', 'desc')
            ->poll('5s')
            ->recordActions([
                Action::make('proposeTaxonomy')
                    ->label('Proponer categorías')
                    ->icon('heroicon-o-sparkles')
                    ->visible(fn (): bool => in_array(
                        auth()->user()?->role,
                        [UserRole::Admin, UserRole::Catalogo, UserRole::Supervisor],
                        true,
                    ))
                    ->requiresConfirmation()
                    ->modalDescription('Genera propuestas pendientes para los productos sin categoría V4.3. No publica nada sin aprobación.')
                    ->action(function (SupplierImportBatch $record): void {
                        ProposeTaxonomyJob::dispatch($record->id);

                        Notification::make()
                            ->title('Propuestas de categoría en cola')
                            ->body('Revisa Catálogo → Propuestas de categoría.')
                            ->success()
                            ->send();
                    }),
            ])
            ->headerActions([
                Action::make('importSegma')
                    ->label('Importar SEGMA')
                    ->icon('heroicon-o-document-arrow-up')
                    ->form([
                        FileUpload::make('file')
                            ->label('Planilla SEGMA (.xlsx)')
                            ->disk('local')
                            ->directory('imports/segma')
                            ->required()
                            ->maxSize(10240),
                        Toggle::make('with_media')
                            ->label('Descargar fotos y documentos')
                            ->default(true),
                    ])
                    ->action(function (array $data): void {
                        ImportSegmaCatalogJob::dispatch(
                            (string) $data['file'],
                            (bool) ($data['with_media'] ?? true),
                            auth()->id(),
                        );

                        Notification::make()
                            ->title('Importación SEGMA en cola')
                            ->body('El avance aparecerá en esta tabla.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSupplierImportBatches::route('/'),
        ];
    }
}
