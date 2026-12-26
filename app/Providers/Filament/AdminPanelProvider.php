<?php

namespace App\Providers\Filament;

use AchyutN\FilamentLogViewer\FilamentLogViewer;
use App\Enums\NavigationGroup;
use App\Filament\Pages\Dashboard;
use App\Settings\JacSettings;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Jacobtims\FilamentLogger\FilamentLoggerPlugin;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;
use Shoaib06\FilamentVersionFooter\VersionFooterPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->authGuard('admin')
            ->profile()
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->resources([
                //
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            // Account card dropped: it sat between the analytics filters and KPIs; sign-out lives in the user menu.
            ->navigationItems([
                NavigationItem::make('Website')
                    ->label(fn (): string => __('View website'))
                    ->url(fn (): string => route('home'), shouldOpenInNewTab: true)
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->group(NavigationGroup::Ksaac)
                    ->sort(PHP_INT_MAX),
                NavigationItem::make('JacWebsite')
                    ->label(fn (): string => __('View website'))
                    ->url(fn (): string => app(JacSettings::class)->websiteUrl(), shouldOpenInNewTab: true)
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->group(NavigationGroup::Jac)
                    ->sort(PHP_INT_MAX),
            ])
            ->globalSearch(false)
            ->databaseNotifications()
            ->sidebarCollapsibleOnDesktop()
            ->brandLogo(fn () => setting('general.logo') ? asset('storage/'.setting('general.logo')) : '')
            ->brandName(config('app.name'))
            ->favicon(fn () => setting('general.favicon') ? asset('storage/'.setting('general.favicon')) : '')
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
            ->plugins([
                FilamentShieldPlugin::make()->globallySearchable(false),
                FilamentLoggerPlugin::make(),
                FilamentLogViewer::make()->navigationGroup(NavigationGroup::Settings),
                SpatieTranslatablePlugin::make()->persist(),
                VersionFooterPlugin::make()->floating(),
            ])
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, fn (): string => view('components/developer-login')->render())->authMiddleware([
                Authenticate::class,
            ]);
    }
}
