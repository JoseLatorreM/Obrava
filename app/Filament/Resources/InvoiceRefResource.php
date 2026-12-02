<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InvoiceRefResource\Pages;
use App\Models\InvoiceRef;
use App\Services\Sii\SiiDteService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class InvoiceRefResource extends Resource
{
    protected static ?string $model = InvoiceRef::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-currency-dollar';

    protected static string|UnitEnum|null $navigationGroup = 'Facturación SII';

    protected static ?string $modelLabel = 'Documento Tributario (DTE)';

    protected static ?string $pluralModelLabel = 'Documentos Emitidos (DTE)';

    public static function canAccess(): bool
    {
        return (bool) config('sii.enabled', false)
            && (bool) auth()->user()?->role?->canViewDte();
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
                TextColumn::make('dte_type')
                    ->label('Tipo')
                    ->formatStateUsing(fn (int $state): string => "DTE {$state}")
                    ->badge(),
                TextColumn::make('folio')->label('Folio')->searchable()->sortable(),
                TextColumn::make('order.number')->label('Orden')->placeholder('—')->searchable(),
                TextColumn::make('rut_receptor')->label('RUT Receptor')->searchable(),
                TextColumn::make('razon_social_receptor')->label('Razón Social')->limit(28)->searchable(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->formatStateUsing(fn (int $state): string => '$'.number_format($state, 0, ',', '.')),
                TextColumn::make('environment')->label('Amb.')->badge(),
                TextColumn::make('sii_status')->label('Estado SII')->badge(),
                TextColumn::make('sii_track_id')->label('TrackID')->placeholder('—'),
                TextColumn::make('issued_date')->label('Fecha')->date('d/m/Y'),
            ])
            ->recordActions([
                Action::make('pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn (InvoiceRef $record): bool => ! empty($record->private_pdf_path))
                    ->url(fn (InvoiceRef $record): string => route('admin.dte.pdf', $record))
                    ->openUrlInNewTab(),
                Action::make('cedible')
                    ->label('Cedible')
                    ->icon('heroicon-o-document-duplicate')
                    ->visible(fn (InvoiceRef $record): bool => ! empty($record->private_cedible_pdf_path))
                    ->url(fn (InvoiceRef $record): string => route('admin.dte.cedible', $record))
                    ->openUrlInNewTab(),
                Action::make('xml')
                    ->label('XML')
                    ->icon('heroicon-o-code-bracket')
                    ->visible(fn (InvoiceRef $record): bool => ! empty($record->private_xml_path))
                    ->url(fn (InvoiceRef $record): string => route('admin.dte.xml', $record)),
                Action::make('sendSii')
                    ->label('Enviar al SII')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn (InvoiceRef $record): bool => (bool) auth()->user()?->role?->canManageDte() && empty($record->sii_track_id))
                    ->requiresConfirmation()
                    ->action(function (InvoiceRef $record, SiiDteService $sii): void {
                        try {
                            $updated = $sii->sendToSii($record, auth()->id());
                            Notification::make()->title("Enviado al SII (TrackID: {$updated->sii_track_id})")->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Error al enviar al SII')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('checkTrackId')
                    ->label('Consultar SII')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn (InvoiceRef $record): bool => ! empty($record->sii_track_id))
                    ->action(function (InvoiceRef $record, SiiDteService $sii): void {
                        try {
                            $updated = $sii->checkSiiStatus($record, auth()->id());
                            Notification::make()->title("Estado SII: {$updated->sii_status}")->body((string) $updated->sii_glosa)->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Error consulta SII')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('issueCreditNote')
                    ->label('Emitir NC (61)')
                    ->icon('heroicon-o-receipt-refund')
                    ->color('danger')
                    ->visible(fn (InvoiceRef $record): bool => (bool) auth()->user()?->role?->canManageDte()
                        && in_array((int) $record->dte_type, [33, 34, 39, 41, 52], true)
                        && $record->sii_status !== 'anulado_nc')
                    ->schema([
                        Select::make('cod_ref')
                            ->label('Código referencia SII')
                            ->options([
                                1 => '1 · Anula documento de referencia',
                                2 => '2 · Corrige texto del documento',
                            ])
                            ->default(1)
                            ->required(),
                        Textarea::make('reason')
                            ->label('Motivo tributario de la Nota de Crédito')
                            ->default('Anula factura por devolución o anulación comercial')
                            ->required(),
                    ])
                    ->action(function (InvoiceRef $record, array $data, SiiDteService $sii): void {
                        try {
                            $nc = $sii->issueCreditNote($record, (int) $data['cod_ref'], (string) $data['reason'], auth()->id());
                            Notification::make()->title("Nota de Crédito DTE 61 Folio {$nc->folio} emitida")->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('No se pudo emitir NC')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoiceRefs::route('/'),
        ];
    }
}
