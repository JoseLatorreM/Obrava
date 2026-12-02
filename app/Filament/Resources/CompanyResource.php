<?php

namespace App\Filament\Resources;

use App\Enums\CompanyStatus;
use App\Enums\UserRole;
use App\Filament\Resources\CompanyResource\Pages;
use App\Models\Company;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Catalog\CompanyCatalogImportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string|UnitEnum|null $navigationGroup = 'Empresas';

    protected static ?string $modelLabel = 'Empresa B2B';

    protected static ?string $pluralModelLabel = 'Empresas B2B';

    public static function form(Schema $schema): Schema
    {
        $canManageCredit = in_array(auth()->user()?->role, [UserRole::Admin, UserRole::Finanzas, UserRole::Supervisor], true);

        return $schema->components([
            Section::make('Identificación tributaria y estado')
                ->columns(3)
                ->schema([
                    TextInput::make('rut_display')->label('RUT')->required(),
                    TextInput::make('rut_norm')->label('RUT normalizado')->required(),
                    Select::make('status')
                        ->label('Estado de cuenta')
                        ->options(collect(CompanyStatus::cases())->mapWithKeys(fn (CompanyStatus $s): array => [$s->value => $s->label()]))
                        ->required(),
                    TextInput::make('business_name')->label('Razón social')->required()->columnSpan(2),
                    TextInput::make('business_activity')->label('Giro comercial')->required(),
                    Select::make('assigned_executive_id')
                        ->label('Ejecutivo comercial asignado')
                        ->options(fn (): array => User::where('role', '!=', UserRole::Cliente->value)->pluck('name', 'id')->all())
                        ->searchable(),
                ]),
            Section::make('Contacto y direcciones')
                ->columns(2)
                ->schema([
                    TextInput::make('contact_name')->label('Nombre contacto')->required(),
                    TextInput::make('contact_email')->label('Correo')->email()->required(),
                    TextInput::make('contact_phone')->label('Teléfono')->required(),
                    TextInput::make('region')->label('Región')->default('RM')->required(),
                    TextInput::make('commune')->label('Comuna')->required(),
                    TextInput::make('billing_address')->label('Dirección facturación')->required(),
                    TextInput::make('dispatch_address')->label('Dirección despacho')->columnSpanFull(),
                ]),
            Section::make('Política de crédito comercial (restringido a Finanzas / Dirección)')
                ->columns(3)
                ->schema([
                    Toggle::make('credit_enabled')
                        ->label('Crédito habilitado')
                        ->disabled(! $canManageCredit),
                    Toggle::make('credit_cash_approved')
                        ->label('Aprobación de caja')
                        ->disabled(! $canManageCredit),
                    Toggle::make('credit_tax_file_reviewed')
                        ->label('Carpeta tributaria revisada')
                        ->disabled(! $canManageCredit),
                    TextInput::make('credit_limit')
                        ->label('Cupo máximo aprobado ($)')
                        ->numeric()
                        ->prefix('$')
                        ->disabled(! $canManageCredit),
                    TextInput::make('credit_days')
                        ->label('Plazo crédito (días)')
                        ->numeric()
                        ->disabled(! $canManageCredit),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('rut_display')->label('RUT')->searchable()->sortable(),
                TextColumn::make('business_name')->label('Razón social')->searchable()->sortable(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (CompanyStatus $state): string => $state->label())
                    ->color(fn (CompanyStatus $state): string => $state->color()),
                TextColumn::make('region')->label('Región'),
                IconColumn::make('credit_enabled')->label('Crédito')->boolean(),
                TextColumn::make('memberships_count')->counts('memberships')->label('Usuarios'),
                TextColumn::make('created_at')->label('Registro')->dateTime('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(collect(CompanyStatus::cases())->mapWithKeys(fn (CompanyStatus $s): array => [$s->value => $s->label()])),
            ])
            ->recordActions([
                Action::make('verifyCompany')
                    ->label('Verificar y activar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Company $record): bool => $record->status !== CompanyStatus::Activa)
                    ->requiresConfirmation()
                    ->action(function (Company $record): void {
                        $before = ['status' => $record->status->value];
                        $record->update([
                            'status' => CompanyStatus::Activa,
                            'verified_at' => now(),
                            'verified_by' => auth()->id(),
                        ]);

                        $promoted = app(CompanyCatalogImportService::class)->promotePendingOffersOnCompanyActivation($record->fresh());

                        app(AuditLogger::class)->log(
                            eventType: 'company.verified',
                            auditable: $record,
                            before: $before,
                            after: ['status' => CompanyStatus::Activa->value, 'promoted_offers' => $promoted],
                            companyId: $record->id,
                            actorId: auth()->id(),
                        );

                        Notification::make()
                            ->title("Empresa {$record->business_name} activada ({$promoted} productos publicados)")
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompanies::route('/'),
            'create' => Pages\CreateCompany::route('/create'),
            'edit' => Pages\EditCompany::route('/{record}/edit'),
        ];
    }
}
