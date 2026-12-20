<?php

namespace App\Providers\Filament;

use App\Filament\Help;
use App\Http\Middleware\ForcePasswordChange;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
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

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->navigationGroups(['Listings', 'Sales', 'Brokers', 'Content', 'System'])
            ->renderHook(PanelsRenderHook::PAGE_HEADER_WIDGETS_BEFORE, function (): string {
                $name = (string) request()->route()?->getName();
                $help = preg_match('/^filament\.admin\.resources\.([a-z-]+)\.index$/', $name, $found) ? (Help::TEXT[$found[1]] ?? null) : null;

                return $help ? '<p style="font-size:14px;opacity:.7">'.e($help).'</p>' : '';
            })
            ->login()
            ->profile()
            // Authenticator-app 2FA with recovery codes. Optional; set ADMIN_MFA_REQUIRED=true in .env to force every admin to use it.
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()], isRequired: (bool) config('marketplace.admin_mfa_required'))
            ->brandName('The Unique Island')
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups(['Listings', 'Hosts', 'Content', 'Integrations', 'System'])
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): string => view('filament.admin-style')->render())
            ->colors([
                'primary' => Color::hex('#1AA6B7'),
                'gray' => Color::Slate,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                ForcePasswordChange::class,
            ]);
    }
}
