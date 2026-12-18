<?php

namespace App\Providers;

use App\Http\Responses\LogoutResponse;
use Filament\Forms\Components\Field;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as FilamentLogoutResponse;
use Filament\Tables\Columns\Column;
use Filament\Tables\Filters\BaseFilter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FilamentLogoutResponse::class, LogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Login dibatasi per akun + IP: mahasiswa di belakang satu Wi-Fi kampus (satu IP publik)
        // tidak saling memblokir; batas per IP yang longgar tetap menahan tebak kata sandi massal.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(120)->by('login-ip|'.$request->ip()),
        ]);

        // Label otomatis Filament (dari nama kolom) diterjemahkan lewat lang/id.json
        Field::configureUsing(fn (Field $field) => $field->translateLabel());
        Column::configureUsing(fn (Column $column) => $column->translateLabel());
        BaseFilter::configureUsing(fn (BaseFilter $filter) => $filter->translateLabel());

        // Produksi ber-HTTPS: pastikan semua URL & aset dibuat dengan skema https.
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
