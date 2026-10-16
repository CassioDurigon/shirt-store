<?php

namespace App\Providers;

use App\Catalog\CatalogProvider;
use App\Catalog\YupooCatalogProvider;
use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CatalogProvider::class, YupooCatalogProvider::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        RateLimiter::for('checkout', fn ($r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('oauth', fn ($r) => Limit::perMinute(10)->by($r->ip()));
        View::composer('layouts.app', function ($view) {
            $view->with('shop', Setting::whereIn('key', ['primary_color', 'favicon_emoji', 'store_name', 'store_email', 'store_phone', 'store_whatsapp'])->pluck('value', 'key'));
        });
    }
}
