<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('set-password', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('demo-buttons', function (Request $request) {
            $person = $request->user()?->id ?? $request->ip();

            return [
                Limit::perMinute(10)->by("minute:{$person}"),
                Limit::perHour(100)->by("hour:{$person}"),
                Limit::perMinute(30)->by('everyone'),
            ];
        });
    }
}
