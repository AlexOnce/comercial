<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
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
            ->login(\App\Filament\Pages\Auth\CustomLogin::class)
            ->brandName('Comercial')
            ->brandLogo(fn() => view('filament.logo'))
            ->sidebarWidth('16rem')
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::Sky,
                'danger' => Color::Red,
                'gray' => Color::Slate,
                'info' => Color::Blue,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->navigationGroups([
                'Análisis y KPIs',
                'Gestión Operativa',
                'Gestión Comercial',
                'Control de Pasajeros',
                'Control de Combustible',
                'Control de Carga',
                'Servicios SAT',
                'Configuración',
                'Configuración Comercial',
                'Seguridad',
            ])

            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->globalSearch(false)
            ->renderHook(
                'panels::head.end',
                fn() => new \Illuminate\Support\HtmlString('
                    <style>
                        /* Ocultar el logo y nombre por defecto de Filament en sidebar y topbar */
                        .fi-sidebar-header > a:not(.custom-brand-link),
                        .fi-sidebar-header-brand:not(.custom-brand-link),
                        .fi-topbar-brand-container:not(.custom-brand-link),
                        .fi-topbar-brand:not(.custom-brand-link),
                        .fi-topbar > div a[href$="/admin"]:not(.custom-brand-link) {
                            display: none !important;
                        }

                        /* Reducir espaciados y padding del sidebar para hacerlo más compacto */
                        .fi-sidebar-nav {
                            padding-top: 0.25rem !important;
                            padding-bottom: 0.25rem !important;
                            gap: 0.25rem !important;
                        }
                        .fi-sidebar-group {
                            margin-top: 0.25rem !important;
                            margin-bottom: 0.25rem !important;
                        }
                        .fi-sidebar-group-header {
                            padding-top: 0.2rem !important;
                            padding-bottom: 0.2rem !important;
                        }
                        .fi-sidebar-item-button {
                            padding-top: 0.3rem !important;
                            padding-bottom: 0.3rem !important;
                            min-height: auto !important;
                        }
                        .fi-sidebar-item-button svg {
                            width: 1.15rem !important;
                            height: 1.15rem !important;
                        }

                        /* Cambio automático de logo TAMEP según tema claro/oscuro */
                        .tamep-logo-light {
                            display: block !important;
                        }
                        .tamep-logo-dark {
                            display: none !important;
                        }
                        html.dark .tamep-logo-light,
                        .dark .tamep-logo-light {
                            display: none !important;
                        }
                        html.dark .tamep-logo-dark,
                        .dark .tamep-logo-dark {
                            display: block !important;
                        }
                    </style>
                '),
            )
            ->renderHook(
                'panels::topbar.start',
                fn() => view('filament.topbar-brand'),
            )
            ->renderHook(
                'panels::user-menu.before',
                fn() => new \Illuminate\Support\HtmlString('
                    <a href="' . url('/app') . '"
                       class="hidden md:inline-flex items-center gap-1.5 mr-3 px-3 py-1.5 rounded-lg text-xs font-semibold border border-sky-200 bg-sky-50 text-sky-700 hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300 dark:hover:bg-sky-900/60 transition-colors">
                        <span>Vista Ejecutiva React</span>
                    </a>
                    <div class="text-right mr-3 hidden sm:block">
                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">' . (auth()->user()?->name ?? 'Usuario') . '</span>
                    </div>
                '),
            )
            ->renderHook(
                'panels::body.end',
                fn() => view('filament.swal-listener'),
            );
    }
}
