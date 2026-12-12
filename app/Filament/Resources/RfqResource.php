<?php

namespace App\Filament\Resources;

use App\Enums\RfqStatus;
use App\Enums\RfqSuggestionStatus;
use App\Filament\Resources\RfqResource\Pages;
use App\Jobs\GenerateRfqSuggestionJob;
use App\Models\Rfq;
use App\Models\SupplierOffer;
use App\Services\QuoteWorkflowService;
use App\Services\Rfq\RfqSuggestionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class RfqResource extends Resource
{
    protected static ?string $model = Rfq::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Operaciones';

    protected static ?string $modelLabel = 'Requerimiento (RFQ)';

    protected static ?string $pluralModelLabel = 'Requerimientos (RFQ)';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('latestSuggestion');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Cabecera del requerimiento')
                ->columns(3)
                ->schema([
                    TextInput::make('folio')->label('Folio')->disabled(),
                    Select::make('status')
                        ->label('Estado')
                        ->options(collect(RfqStatus::cases())->mapWithKeys(fn (RfqStatus $s): array => [$s->value => $s->label()]))
                        ->required(),
                    TextInput::make('delivery_region')->label('Región entrega')->required(),
                    TextInput::make('contact_name')->label('Contacto')->disabled(),
                    TextInput::make('contact_email')->label('Correo')->disabled(),
                    TextInput::make('title')->label('Referencia / Obra'),
                    Textarea::make('exception_reason')->label('Observaciones / Excepciones')->rows(2)->columnSpanFull(),
                ]),
            Section::make('Homologación de líneas y selección de oferta')
                ->schema([
                    Repeater::make('lines')
                        ->relationship()
                        ->label('Líneas solicitadas')
                        ->columns(3)
                        ->schema([
                            TextInput::make('original_text')->label('Texto solicitado')->columnSpan(2)->required(),
                            TextInput::make('quantity')->label('Cantidad')->numeric()->required(),
                            TextInput::make('unit')->label('Unidad')->required(),
                            Select::make('matched_product_id')
                                ->label('Producto maestro OBRAVA')
                                ->relationship('matchedProduct', 'name')
                                ->searchable()
                                ->preload(),
                            Select::make('selected_offer_id')
                                ->label('Oferta proveedor seleccionada')
                                ->options(fn (): array => SupplierOffer::with('supplier')
                                    ->where('is_active', true)
                                    ->get()
                                    ->mapWithKeys(fn (SupplierOffer $o): array => [
                                        $o->id => "{$o->supplier?->name} · {$o->external_sku} ($".number_format($o->net_cost, 0, ',', '.')." / stock: {$o->stock_qty})",
                                    ])
                                    ->all())
                                ->searchable(),
                            Select::make('match_status')
                                ->label('Estado homologación')
                                ->options([
                                    'exacta' => 'Exacta (lista para cotizar)',
                                    'datos_incompletos' => 'Datos incompletos',
                                    'fuera_catalogo' => 'Fuera de catálogo',
                                    'oferta_vencida' => 'Oferta vencida',
                                ])
                                ->required(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $canOverride = auth()->user()?->role?->canApproveOverrides() ?? false;

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('folio')->label('Folio')->searchable()->sortable(),
                TextColumn::make('company.business_name')->label('Empresa')->placeholder('Solicitud pública')->searchable(),
                TextColumn::make('title')->label('Obra / Ref.')->limit(35)->placeholder('General'),
                TextColumn::make('delivery_region')->label('Región'),
                TextColumn::make('lines_count')->counts('lines')->label('Líneas'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (RfqStatus $state): string => $state->label())
                    ->color(fn (RfqStatus $state): string => $state->color()),
                TextColumn::make('latestSuggestion.status')
                    ->label('Borrador IA')
                    ->badge()
                    ->formatStateUsing(fn (?RfqSuggestionStatus $state): string => $state?->label() ?? 'Sin borrador')
                    ->color(fn (?RfqSuggestionStatus $state): string => $state?->color() ?? 'gray')
                    ->placeholder('Sin borrador'),
                TextColumn::make('created_at')->label('Ingreso')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(collect(RfqStatus::cases())->mapWithKeys(fn (RfqStatus $s): array => [$s->value => $s->label()])),
                TernaryFilter::make('has_suggestion')
                    ->label('Borrador IA')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('latestSuggestion'),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave('latestSuggestion'),
                    ),
                TernaryFilter::make('pending_suggestion')
                    ->label('Borrador pendiente')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas(
                            'latestSuggestion',
                            fn (Builder $suggestion): Builder => $suggestion->where('status', RfqSuggestionStatus::Pendiente->value),
                        ),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave(
                            'latestSuggestion',
                            fn (Builder $suggestion): Builder => $suggestion->where('status', RfqSuggestionStatus::Pendiente->value),
                        ),
                    ),
            ])
            ->recordActions([
                Action::make('generateSuggestion')
                    ->label('Generar borrador IA')
                    ->icon('heroicon-o-sparkles')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalDescription('Genera un borrador de respuesta para el ejecutivo. No emite cotización ni fija precios.')
                    ->action(function (Rfq $record): void {
                        GenerateRfqSuggestionJob::dispatch($record->id);

                        Notification::make()
                            ->title('Borrador en cola')
                            ->body('Se generará con el contexto actual del RFQ.')
                            ->success()
                            ->send();
                    }),
                Action::make('viewSuggestion')
                    ->label('Ver borrador')
                    ->icon('heroicon-o-document-text')
                    ->visible(fn (Rfq $record): bool => $record->latestSuggestion !== null)
                    ->modalHeading(fn (Rfq $record): string => "Borrador IA · {$record->folio}")
                    ->modalContent(fn (Rfq $record) => view('filament.rfq-suggestion', [
                        'suggestion' => $record->latestSuggestion,
                    ]))
                    ->modalWidth('3xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
                Action::make('useSuggestion')
                    ->label('Marcar borrador usado')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Rfq $record): bool => $record->latestSuggestion?->status === RfqSuggestionStatus::Pendiente)
                    ->action(function (Rfq $record): void {
                        $suggestion = $record->latestSuggestion;

                        if ($suggestion === null) {
                            return;
                        }

                        app(RfqSuggestionService::class)->markUsed($suggestion, auth()->user());

                        Notification::make()->title('Borrador marcado como usado')->success()->send();
                    }),
                Action::make('dismissSuggestion')
                    ->label('Descartar borrador')
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->visible(fn (Rfq $record): bool => $record->latestSuggestion?->status === RfqSuggestionStatus::Pendiente)
                    ->action(function (Rfq $record): void {
                        $suggestion = $record->latestSuggestion;

                        if ($suggestion === null) {
                            return;
                        }

                        app(RfqSuggestionService::class)->dismiss($suggestion, auth()->user());

                        Notification::make()->title('Borrador descartado')->success()->send();
                    }),
                Action::make('issueQuote')
                    ->label('Emitir cotización')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->schema([
                        Toggle::make('supervisor_override')
                            ->label('Override de supervisor (omitir bloqueo mínimo / contribución)')
                            ->visible($canOverride),
                        Textarea::make('override_reason')
                            ->label('Motivo de override (obligatorio si activa override)')
                            ->rows(2)
                            ->visible($canOverride),
                    ])
                    ->action(function (Rfq $record, array $data): void {
                        try {
                            $quote = app(QuoteWorkflowService::class)->issueFromRfq(
                                rfq: $record,
                                issuer: auth()->user(),
                                supervisorOverride: (bool) ($data['supervisor_override'] ?? false),
                                overrideReason: $data['override_reason'] ?? null,
                            );

                            Notification::make()
                                ->title("Cotización {$quote->number} (V{$quote->version}) emitida")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Emisión bloqueada')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRfqs::route('/'),
            'edit' => Pages\EditRfq::route('/{record}/edit'),
        ];
    }
}
