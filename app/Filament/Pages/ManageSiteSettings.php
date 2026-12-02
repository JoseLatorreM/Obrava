<?php

namespace App\Filament\Pages;

use App\Services\AuditLogger;
use App\Settings\SiteSettings;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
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
                    TextInput::make('min_order_amount')
                        ->label('Pedido mínimo comercial ($)')
                        ->numeric()
                        ->prefix('$')
                        ->required(),
                    Select::make('threshold_calculation_base')
                        ->label('Base de umbrales comerciales')
                        ->options([
                            'net' => 'Neto sin IVA',
                            'gross' => 'Bruto con IVA',
                        ])
                        ->required(),
                    Toggle::make('thresholds_base_approved')
                        ->label('Base de umbrales ratificada'),
                    TextInput::make('free_shipping_threshold')
                        ->label('Umbral despacho gratis RM (>)')
                        ->numeric()
                        ->prefix('$')
                        ->required(),
                    TextInput::make('launch_region')
                        ->label('Región de lanzamiento')
                        ->required(),
                    TextInput::make('default_target_margin_percent')
                        ->label('Margen objetivo base (%)')
                        ->numeric()
                        ->suffix('%')
                        ->required(),
                    TextInput::make('min_contribution_amount')
                        ->label('Contribución mínima neta ($)')
                        ->numeric()
                        ->prefix('$')
                        ->required(),
                    TextInput::make('min_contribution_percent')
                        ->label('Contribución mínima (%)')
                        ->numeric()
                        ->suffix('%')
                        ->required(),
                    TextInput::make('policy_version')
                        ->label('Versión de política')
                        ->numeric()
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
                'free_shipping_threshold' => app(SiteSettings::class)->free_shipping_threshold,
                'policy_version' => app(SiteSettings::class)->policy_version,
            ],
            actorId: auth()->id(),
        );
    }
}
