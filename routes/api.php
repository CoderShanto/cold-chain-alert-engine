<?php

use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\AlertRuleController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ReadingController;
use App\Http\Controllers\Api\SensorController;
use App\Http\Controllers\Api\WebhookDeliveryController;
use App\Http\Controllers\Api\WebhookEndpointController;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

// Sensor Reading Route (API Key auth + rate limited)
Route::post('/readings', [ReadingController::class, 'store'])
    ->middleware(['sensor.api.key', 'throttle:ingestion']);

// Protected Routes (User Token + Tenant + API rate limit)
Route::middleware(['auth:sanctum', 'tenant', 'throttle:api'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Specific routes MUST come before apiResource (wildcard) routes
    Route::get('/sensors/status', [SensorController::class, 'status']);

    Route::apiResource('sensors', SensorController::class);
    Route::apiResource('alert-rules', AlertRuleController::class);
    Route::apiResource('webhooks', WebhookEndpointController::class);

    Route::get('/alerts', [AlertController::class, 'index']);

    Route::get('/webhook-deliveries', [WebhookDeliveryController::class, 'index']);
    Route::post('/webhook-deliveries/{delivery}/resend', [WebhookDeliveryController::class, 'resend']);
});
