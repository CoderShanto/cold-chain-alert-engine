<?php

use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SensorApiKeyAuth;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // আমাদের তৈরি করা Tenant Middleware এখানে রেজিস্টার করা হলো
        $middleware->alias([
            'tenant' => ResolveTenant::class,
            'sensor.api.key' => SensorApiKeyAuth::class, 
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
