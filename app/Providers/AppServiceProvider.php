<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Services\StoreStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Waktu & bahasa Indonesia. Ubah lewat config/playzone.php / .env.
        $timezone = config('playzone.timezone');
        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);
        Carbon::setLocale(config('playzone.locale'));

        // Data yang dibutuhkan layout (badge notifikasi, pill BUKA/TUTUP di header).
        View::composer('layouts.app', function ($view) {
            $view->with([
                'unreadCount' => AppNotification::unread()->count(),
                'store' => app(StoreStatus::class)->today(),
            ]);
        });
    }
}
