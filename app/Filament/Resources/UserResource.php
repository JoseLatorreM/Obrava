<?php

namespace App\Filament\Resources;

use App\Enums\CustomerType;
use App\Enums\UserRole;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?string $modelLabel = 'Usuario';

    protected static ?string $pluralModelLabel = 'Usuarios y clientes';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required(),
            TextInput::make('email')->label('Correo')->email()->required()->unique(ignoreRecord: true),
            Select::make('role')
                ->label('Rol')
                ->options(collect(UserRole::cases())->mapWithKeys(fn (UserRole $r): array => [$r->value => $r->label()]))
                ->required(),
            Select::make('customer_type')
                ->label('Tipo de cliente')
                ->options(collect(CustomerType::cases())->mapWithKeys(fn (CustomerType $c): array => [$c->value => $c->label()]))
                ->required(),
            TextInput::make('rut')->label('RUT'),
            TextInput::make('business_name')->label('Razón social'),
            TextInput::make('business_activity')->label('Giro'),
            TextInput::make('phone')->label('Teléfono'),
            TextInput::make('password')
                ->label('Contraseña')
                ->password()
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->required(fn (string $operation): bool => $operation === 'create'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable(),
                TextColumn::make('email')->label('Correo')->searchable(),
                TextColumn::make('role')
                    ->label('Rol')
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state): string => $state->label()),
                TextColumn::make('business_name')->label('Empresa')->placeholder('-'),
                TextColumn::make('created_at')->label('Registro')->date('d/m/Y'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
