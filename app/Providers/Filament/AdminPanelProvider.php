<?php

namespace App\Providers\Filament;

use App\Http\Middleware\SetWebLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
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

/**
 * Panel de administración en /admin (#220, ADR-0002). Sin login propio: se
 * entra con la cuenta de la web y User::canAccessPanel() deja pasar solo a
 * moderadores y admins. Cada recurso se autoriza con su Policy, y en modo
 * estricto: si a una Policy le falta un método, falla en vez de dejar pasar.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('zBooks')
            ->colors(['primary' => Color::hex('#4c3ba0')])
            ->strictAuthorization()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->widgets([AccountWidget::class])
            ->middleware(self::middleware())
            ->authMiddleware([Authenticate::class]);
    }

    /**
     * Los de Filament y, al final, el idioma de la web (ADR-0011).
     *
     * @return list<class-string>
     */
    private static function middleware(): array
    {
        return [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            AuthenticateSession::class,
            ShareErrorsFromSession::class,
            PreventRequestForgery::class,
            SubstituteBindings::class,
            DisableBladeIconComponents::class,
            DispatchServingFilamentEvent::class,
            SetWebLocale::class,
        ];
    }
}
