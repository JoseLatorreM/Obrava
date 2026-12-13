<?php

namespace App\Filament\Resources;

use App\Enums\BravoQuoteChannel;
use App\Enums\BravoQuoteStatus;
use App\Filament\Resources\BravoQuoteResource\Pages;
use App\Models\BravoQuote;
use App\Services\BravoQuote\BravoQuoteService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class BravoQuoteResource extends Resource
{
    protected static ?string $model = BravoQuote::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Operaciones';

    protected static ?string $modelLabel = 'Cotización BRAVO';

    protected static ?string $pluralModelLabel = 'Cotizaciones BRAVO';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('folio')->label('Folio')->searchable(),
                TextColumn::make('contact_name')->label('Contacto')->searchable(),
                TextColumn::make('contact_email')->label('Correo')->searchable()->placeholder('—'),
                TextColumn::make('contact_phone')->label('WhatsApp')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('company')->label('Empresa')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('channel')
                    ->label('Canal')
                    ->badge()
                    ->formatStateUsing(fn (BravoQuoteChannel $state): string => $state->label()),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (BravoQuoteStatus $state): string => $state->color())
                    ->formatStateUsing(fn (BravoQuoteStatus $state): string => $state->label()),
                TextColumn::make('total')->label('Total')->money('CLP', divideBy: 1),
                TextColumn::make('sent_at')->label('Enviada')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextColumn::make('next_follow_up_at')->label('Próximo seguimiento')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextColumn::make('follow_up_count')->label('Seguimientos')->alignCenter(),
                IconColumn::make('viewed_at')->label('Vista')->boolean()->getStateUsing(fn (BravoQuote $record): bool => $record->viewed_at !== null)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(collect(BravoQuoteStatus::cases())->mapWithKeys(fn (BravoQuoteStatus $status): array => [$status->value => $status->label()])),
                SelectFilter::make('channel')
                    ->label('Canal')
                    ->options(collect(BravoQuoteChannel::cases())->mapWithKeys(fn (BravoQuoteChannel $channel): array => [$channel->value => $channel->label()])),
            ])
            ->recordActions([
                Action::make('pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (BravoQuote $record): string => $record->pdfUrl())
                    ->openUrlInNewTab(),
                Action::make('resend')
                    ->label('Reenviar')
                    ->icon('heroicon-o-paper-airplane')
                    ->requiresConfirmation()
                    ->visible(fn (BravoQuote $record): bool => $record->isResendable())
                    ->action(fn (BravoQuote $record) => app(BravoQuoteService::class)->resend($record)),
                Action::make('responded')
                    ->label('Marcar respondida')
                    ->icon('heroicon-o-check')
                    ->requiresConfirmation()
                    ->visible(fn (BravoQuote $record): bool => $record->isOpen() && $record->responded_at === null)
                    ->action(fn (BravoQuote $record) => $record->markResponded()),
                Action::make('close')
                    ->label('Cerrar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (BravoQuote $record): bool => $record->isOpen())
                    ->action(fn (BravoQuote $record) => app(BravoQuoteService::class)->close($record, 'Cerrada desde el panel.')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBravoQuotes::route('/'),
        ];
    }
}
