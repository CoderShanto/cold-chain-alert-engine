<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Sensor ingestion rate limiter (per API key)
        RateLimiter::for('ingestion', function (Request $request) {
            $apiKey = $request->header('X-Sensor-Key') ?? 'anonymous';

            return Limit::perMinute(60)->by($apiKey);
        });

        // User API rate limiter (per user)
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        // Login rate limiter (stricter, per IP)
        RateLimiter::for('login', function (Request $request) {
            return [
                Limit::perMinute(5)->by($request->ip()),
                Limit::perDay(20)->by($request->ip()),
            ];
        });
    }
}
