<?php

namespace App\Providers;

use App\Models\City;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Debug pages show SQL, stack traces and settings. Never on a live server, whatever .env says.
        if ($this->app->isProduction() && config('app.debug')) {
            config(['app.debug' => false]);
            Log::warning('APP_DEBUG=true was ignored because APP_ENV=production.');
        }

        // Only trust X-Forwarded-For from proxies that are configured explicitly.
        $proxies = trim((string) config('app.trusted_proxies'));
        if ($proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        View::composer('partials.footer', fn ($view) => $view->with(
            'footerCities',
            City::orderBy('name')->get(['name', 'slug'])
        ));
    }
}
