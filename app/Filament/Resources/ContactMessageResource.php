<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContactMessageResource\Pages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|UnitEnum|null $navigationGroup = 'Contenido';

    protected static ?string $modelLabel = 'Mensaje de contacto';

    protected static ?string $pluralModelLabel = 'Mensajes de contacto';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->disabled(),
            TextInput::make('email')->label('Correo')->disabled(),
            TextInput::make('phone')->label('Teléfono')->disabled(),
            TextInput::make('company')->label('Empresa')->disabled(),
            TextInput::make('subject')->label('Asunto')->disabled()->columnSpanFull(),
            Textarea::make('message')->label('Mensaje')->rows(5)->disabled()->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable(),
                TextColumn::make('email')->label('Correo')->searchable(),
                TextColumn::make('company')->label('Empresa')->placeholder('-'),
                TextColumn::make('subject')->label('Asunto')->limit(40),
                IconColumn::make('read_at')->label('Leído')->boolean()->getStateUsing(fn (ContactMessage $r): bool => $r->read_at !== null),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([
                Action::make('markRead')
                    ->label('Marcar leído')
                    ->visible(fn (ContactMessage $record): bool => $record->read_at === null)
                    ->action(fn (ContactMessage $record): bool => $record->update(['read_at' => now()])),
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContactMessages::route('/'),
        ];
    }
}
