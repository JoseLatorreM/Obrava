<?php

namespace App\Providers\Filament;

use App\Http\Middleware\AdminAuthenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('OBRAVA.CL')
            ->brandLogo(asset('images/brand/logos/Horizontal_compacto_claro.svg'))
            ->darkModeBrandLogo(asset('images/brand/logos/Horizontal_compacto_azul.svg'))
            ->brandLogoHeight('1.75rem')
            ->favicon(asset('favicon.svg'))
            ->font('Inter')
            ->colors([
                'primary' => Color::hex('#0B1F3B'),
                'warning' => Color::hex('#F4C542'),
                'gray' => Color::Slate,
            ])
            ->navigationGroups([
                NavigationGroup::make('Operaciones'),
                NavigationGroup::make('Facturación SII'),
                NavigationGroup::make('Empresas'),
                NavigationGroup::make('Catálogo'),
                NavigationGroup::make('Reglas Comerciales'),
                NavigationGroup::make('Integraciones API'),
                NavigationGroup::make('Contenido'),
                NavigationGroup::make('Configuración'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->databaseNotifications()
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                AdminAuthenticate::class,
            ]);
    }
}
