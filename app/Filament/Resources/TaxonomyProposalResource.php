<?php

namespace App\Filament\Resources;

use App\Enums\TaxonomyProposalStatus;
use App\Enums\UserRole;
use App\Filament\Resources\TaxonomyProposalResource\Actions\TaxonomyProposalActions;
use App\Filament\Resources\TaxonomyProposalResource\Pages;
use App\Models\TaxonomyProposal;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TaxonomyProposalResource extends Resource
{
    protected static ?string $model = TaxonomyProposal::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?string $modelLabel = 'Propuesta de categoría';

    protected static ?string $pluralModelLabel = 'Propuestas de categoría';

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, [UserRole::Admin, UserRole::Catalogo, UserRole::Supervisor], true);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = TaxonomyProposal::query()->pending()->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('product.name')
                    ->label('Producto')
                    ->searchable()
                    ->limit(45)
                    ->wrap(),
                TextColumn::make('product.obrava_sku')
                    ->label('SKU')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('batch.filename')
                    ->label('Lote')
                    ->limit(22)
                    ->placeholder('Manual')
                    ->toggleable(),
                TextColumn::make('proposed_code')
                    ->label('Código')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('proposed_path')
                    ->label('Ruta V4.3')
                    ->limit(55)
                    ->wrap()
                    ->placeholder('Sin propuesta'),
                TextColumn::make('method')
                    ->label('Método')
                    ->badge()
                    ->formatStateUsing(fn (string $state, TaxonomyProposal $record): string => $record->methodLabel())
                    ->color(fn (string $state): string => match ($state) {
                        'ai' => 'info',
                        'review' => 'danger',
                        'manual' => 'gray',
                        default => 'success',
                    }),
                TextColumn::make('confidence')
                    ->label('Confianza')
                    ->badge()
                    ->color(fn (int $state, TaxonomyProposal $record): string => $record->confidenceColor()),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (TaxonomyProposalStatus $state): string => $state->label())
                    ->color(fn (TaxonomyProposalStatus $state): string => $state->color()),
                TextColumn::make('reviewer.name')
                    ->label('Revisó')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Generada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(collect(TaxonomyProposalStatus::cases())
                        ->mapWithKeys(fn (TaxonomyProposalStatus $status): array => [$status->value => $status->label()])),
                SelectFilter::make('method')
                    ->label('Método')
                    ->options([
                        'matcher' => 'Guía IA',
                        'rule' => 'Regla curada',
                        'offer' => 'Categoría de oferta',
                        'ai' => 'IA',
                        'review' => 'Revisar',
                        'manual' => 'Corrección manual',
                    ]),
                SelectFilter::make('supplier_import_batch_id')
                    ->label('Lote')
                    ->relationship('batch', 'filename'),
                TernaryFilter::make('has_code')
                    ->label('Con código propuesto')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('proposed_code'),
                        false: fn (Builder $query): Builder => $query->whereNull('proposed_code'),
                    ),
                SelectFilter::make('confidence_range')
                    ->label('Confianza')
                    ->options([
                        'alta' => 'Alta (85+)',
                        'media' => 'Media (60-84)',
                        'baja' => 'Baja (<60)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'alta' => $query->where('confidence', '>=', 85),
                            'media' => $query->whereBetween('confidence', [60, 84]),
                            'baja' => $query->where('confidence', '<', 60),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions(TaxonomyProposalActions::record())
            ->bulkActions(TaxonomyProposalActions::bulk());
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTaxonomyProposals::route('/'),
        ];
    }
}
