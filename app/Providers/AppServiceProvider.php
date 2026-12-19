<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Freno contra dobles envíos y scripts: cada guardia puede mandar
        // hasta 10 rondines o incidentes por minuto. Va por usuario, no por
        // IP, porque varios guardias pueden compartir la misma red celular.
        RateLimiter::for('rondines', function (Request $request) {
            return Limit::perMinute(10)->by('rondines:'.($request->user()?->id ?: $request->ip()));
        });
    }
}
