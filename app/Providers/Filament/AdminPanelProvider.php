<?php

namespace App\Providers\Filament;

use App\Enums\StatusTone;
use App\Http\Controllers\ReportController;
use App\Http\Middleware\ApplyDatabaseContext;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // Tanpa ->login(): tamu yang membuka /admin diarahkan ke /masuk, satu halaman masuk untuk semua peran.
            ->brandName('SIPinjam FIK')
            ->databaseNotifications()
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.25rem')
            ->font('Plus Jakarta Sans')
            ->favicon('/favicon.svg')
            ->darkMode(false)
            // Sidebar Filament diingat terbuka (default) sehingga menutupi halaman saat panel dibuka di HP.
            // Sebelum Alpine berjalan, tandai tertutup untuk layar < 1024px; desktop tidak terpengaruh.
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => '<style>'.StatusTone::cssVariables().'</style>')
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => '<script>try{if(window.innerWidth<1024){localStorage.setItem("isOpen","false")}}catch(e){}</script>')
            ->colors([
                'primary' => Color::hex('#c8102e'),
                'gray' => Color::Neutral,
                ...StatusTone::filamentColors(),
            ])
            ->navigationGroups([
                'Peminjaman',
                'Ruang & Aset',
                'Akademik',
                'Laporan',
                'Pengaturan',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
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
                ApplyDatabaseContext::class,
            ])
            ->authenticatedRoutes(function (): void {
                Route::get('laporan/{report}/data', [ReportController::class, 'data'])->name('reports.data');
                Route::get('laporan/{report}/excel', [ReportController::class, 'excel'])->name('reports.excel');
            });
    }
}
