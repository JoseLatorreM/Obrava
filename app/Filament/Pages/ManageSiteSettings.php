<?php

namespace App\Filament\Pages;

use App\Services\AuditLogger;
use App\Services\Commercial\CommercialParameters;
use App\Settings\SiteSettings;
use BackedEnum;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use UnitEnum;

class ManageSiteSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?string $navigationLabel = 'Políticas y datos';

    protected static ?string $title = 'Configuración general y políticas comerciales P0';

    protected static string $settings = SiteSettings::class;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Parámetros publicados del motor (TEC02)')
                ->description('Fuente única de reglas comerciales. Se editan en resources/data/parametros-motor y se versionan en el repositorio.')
                ->columns(3)
                ->schema([
                    Placeholder::make('policy_document')
                        ->label('Documento')
                        ->content(fn (): string => app(CommercialParameters::class)->policy()->document),
                    Placeholder::make('policy_version_published')
                        ->label('Versión publicada')
                        ->content(fn (): string => app(CommercialParameters::class)->version()),
                    Placeholder::make('policy_status_published')
                        ->label('Estado')
                        ->content(fn (): string => ucfirst(app(CommercialParameters::class)->policy()->status)),
                    Placeholder::make('policy_target_margin')
                        ->label('Margen objetivo')
                        ->content(fn (): string => number_format(app(CommercialParameters::class)->policy()->targetMarginPercent, 1, ',', '.').' %'),
                    Placeholder::make('policy_monthly_margin')
                        ->label('Objetivo mensual')
                        ->content(fn (): string => number_format(app(CommercialParameters::class)->policy()->monthlyAverageMarginPercent, 1, ',', '.').' %'),
                    Placeholder::make('policy_min_contribution')
                        ->label('Contribución mínima por pedido')
                        ->content(fn (): string => sprintf(
                            '$%s (referencia de revisión %s%%)',
                            number_format(app(CommercialParameters::class)->policy()->minContributionAmount, 0, ',', '.'),
                            number_format(app(CommercialParameters::class)->policy()->reviewReferenceMarginPercent, 1, ',', '.'),
                        )),
                    Placeholder::make('policy_strategic_review')
                        ->label('Revisión estratégica bajo')
                        ->content(fn (): string => number_format(app(CommercialParameters::class)->policy()->strategicReviewBelowMarginPercent, 1, ',', '.').' %'),
                    Placeholder::make('policy_min_order')
                        ->label('Pedido mínimo')
                        ->content(fn (): string => sprintf(
                            '$%s (%s)',
                            number_format(app(CommercialParameters::class)->policy()->minOrderAmount, 0, ',', '.'),
                            app(CommercialParameters::class)->policy()->minOrderBase === 'gross' ? 'bruto' : 'neto',
                        )),
                    Placeholder::make('policy_shipping_revision')
                        ->label('Revisión de despacho')
                        ->content(fn (): string => app(CommercialParameters::class)->revision()),
                    Placeholder::make('policy_source')
                        ->label('Origen')
                        ->columnSpan(2)
                        ->content(fn (): string => app(CommercialParameters::class)->policy()->source),
                    Placeholder::make('policy_degraded')
                        ->label('Estado del archivo')
                        ->columnSpanFull()
                        ->content(fn (): string => app(CommercialParameters::class)->isDegraded()
                            ? '⚠ Parámetros TEC02 no disponibles; se está usando el respaldo de SiteSettings. Revisar el log.'
                            : 'Parámetros cargados correctamente.'),
                ]),
            Section::make('Políticas comerciales P0 (parametrizables)')
                ->columns(3)
                ->schema([
                    Toggle::make('public_prices_enabled')
                        ->label('Exponer precios públicos (B2C)')
                        ->helperText('Por defecto desactivado hasta definición de Dirección.'),
                    Toggle::make('direct_checkout_enabled')
                        ->label('Habilitar checkout directo público')
                        ->helperText('Por defecto el flujo es por requerimiento / cotización B2B.'),
                    Toggle::make('ai_assistant_enabled')
                        ->label('Activar BRAVO con IA')
                        ->helperText('Requiere OBRAVA_AI_ENABLED=true y MINIMAX_API_KEY configurada. Sin ambos, BRAVO opera en modo determinístico.'),
                    TextInput::make('launch_region')
                        ->label('Región de lanzamiento')
                        ->required(),
                ]),
            Section::make('Contacto y operación comercial')
                ->columns(2)
                ->schema([
                    TextInput::make('company_name')
                        ->label('Nombre comercial')
                        ->required(),
                    TextInput::make('contact_email')
                        ->label('Correo de contacto')
                        ->email()
                        ->required(),
                    TextInput::make('sales_email')
                        ->label('Correo de ventas / cotizaciones')
                        ->email()
                        ->required(),
                    TextInput::make('contact_phone')
                        ->label('Teléfono')
                        ->required(),
                    TextInput::make('whatsapp_number')
                        ->label('WhatsApp')
                        ->required(),
                    TextInput::make('business_hours')
                        ->label('Horario de atención')
                        ->required(),
                    TextInput::make('address')
                        ->label('Dirección / ubicación')
                        ->columnSpanFull()
                        ->required(),
                ]),
            Section::make('Pago por transferencia bancaria')
                ->description('Datos que verá el cliente en el portal al pagar una orden. Sin estos datos el portal no ofrece la transferencia.')
                ->columns(2)
                ->schema([
                    Toggle::make('bank_transfer_enabled')
                        ->label('Habilitar pago por transferencia')
                        ->helperText('Si se desactiva, el portal solo muestra la coordinación comercial.')
                        ->columnSpanFull(),
                    TextInput::make('bank_name')
                        ->label('Banco')
                        ->maxLength(80)
                        ->required(fn (Get $get): bool => (bool) $get('bank_transfer_enabled')),
                    Select::make('bank_account_type')
                        ->label('Tipo de cuenta')
                        ->options([
                            'Cuenta corriente' => 'Cuenta corriente',
                            'Cuenta vista' => 'Cuenta vista',
                            'Cuenta de ahorro' => 'Cuenta de ahorro',
                            'Cuenta RUT' => 'Cuenta RUT',
                        ])
                        ->required(),
                    TextInput::make('bank_account_number')
                        ->label('Número de cuenta')
                        ->maxLength(40)
                        ->required(fn (Get $get): bool => (bool) $get('bank_transfer_enabled')),
                    TextInput::make('bank_account_holder')
                        ->label('Titular de la cuenta')
                        ->maxLength(120)
                        ->required(fn (Get $get): bool => (bool) $get('bank_transfer_enabled')),
                    TextInput::make('bank_account_rut')
                        ->label('RUT del titular')
                        ->maxLength(12),
                    TextInput::make('bank_transfer_email')
                        ->label('Correo para avisos de transferencia')
                        ->email()
                        ->helperText('Recibe el comprobante adjunto cuando el cliente declara una transferencia.')
                        ->maxLength(255),
                    Textarea::make('bank_transfer_instructions')
                        ->label('Instrucciones para el cliente')
                        ->rows(3)
                        ->columnSpanFull()
                        ->required(),
                ]),
            Section::make('Impuestos y avisos comerciales')
                ->columns(2)
                ->schema([
                    TextInput::make('tax_rate')
                        ->label('IVA (%)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(50)
                        ->required(),
                    Textarea::make('delivery_notice')
                        ->label('Aviso de disponibilidad y despacho')
                        ->rows(2)
                        ->columnSpanFull()
                        ->required(),
                ]),
        ]);
    }

    protected function afterSave(): void
    {
        app(AuditLogger::class)->log(
            eventType: 'settings.commercial_policy_updated',
            after: [
                'public_prices_enabled' => app(SiteSettings::class)->public_prices_enabled,
                'min_order_amount' => app(SiteSettings::class)->min_order_amount,
                'min_contribution_amount' => app(SiteSettings::class)->min_contribution_amount,
                'shipping_policy_revision' => app(SiteSettings::class)->shipping_policy_revision,
                'policy_version' => app(SiteSettings::class)->policy_version,
                'published_policy_version' => app(CommercialParameters::class)->version(),
                'published_policy_degraded' => app(CommercialParameters::class)->isDegraded(),
            ],
            actorId: auth()->id(),
        );
    }
}
