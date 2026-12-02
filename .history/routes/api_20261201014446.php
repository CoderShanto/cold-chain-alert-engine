<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SensorController;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::post('/login', [AuthController::class, 'login']);

// Protected Routes (Requires Auth Token + Tenant Context)
Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Sensor Routes
    Route::apiResource('sensors', SensorController::class);

    // Sensor Reading Route (Authenticated by API Key, not User Token)
Route::post('/readings', [\App\Http\Controllers\Api\ReadingController::class, 'store'])
    ->middleware('sensor.api.key');
});
