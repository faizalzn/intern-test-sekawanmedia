<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('admin', fn ($user) => $user->isAdmin());
        Paginator::useTailwind();
        // Nama bulan/hari pada translatedFormat() mengikuti APP_LOCALE (default: id).
        Carbon::setLocale(config('app.locale'));
    }
}
