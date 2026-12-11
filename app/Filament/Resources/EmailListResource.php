<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EmailListResource\Pages;
use App\Models\EmailList;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EmailListResource extends Resource
{
    protected static ?string $model = EmailList::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $modelLabel = 'Lista de correo';

    protected static ?string $pluralModelLabel = 'Listas de correo';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nombre de la lista')
                ->required()
                ->maxLength(160),
            TextInput::make('source')
                ->label('Origen')
                ->maxLength(160)
                ->helperText('De dónde salieron estos contactos: formulario web, feria, base 2025…'),
            Toggle::make('is_newsletter')
                ->label('Lista de newsletter')
                ->helperText('Habilita el límite de 1 envío al mes para esta lista.'),
            Textarea::make('description')
                ->label('Descripción')
                ->rows(3)
                ->maxLength(500)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Lista')->searchable(),
                TextColumn::make('is_newsletter')
                    ->label('Newsletter')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Newsletter' : '—')
                    ->color(fn (bool $state): string => $state ? 'warning' : 'gray'),
                TextColumn::make('source')->label('Origen')->placeholder('-'),
                TextColumn::make('contacts_count')->label('Contactos')->counts('contacts')->alignRight(),
                TextColumn::make('campaigns_count')->label('Campañas')->counts('campaigns')->alignRight(),
                TextColumn::make('created_at')->label('Creada')->dateTime('d/m/Y'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmailLists::route('/'),
            'create' => Pages\CreateEmailList::route('/create'),
            'edit' => Pages\EditEmailList::route('/{record}/edit'),
        ];
    }
}
