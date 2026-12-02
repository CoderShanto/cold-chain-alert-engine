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
Route::post('/login', [AuthController::class, 'login']);

// Sensor Reading Route (Authenticated by API Key, NOT User Token)
// Must stay outside auth:sanctum group
Route::post('/readings', [ReadingController::class, 'store'])
    ->middleware('sensor.api.key');

// Protected Routes (Requires Auth Token + Tenant Context)
Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Specific routes MUST come before apiResource (wildcard) routes
    Route::get('/sensors/status', [SensorController::class, 'status']);

    // Sensor Routes
    Route::apiResource('sensors', SensorController::class);

    // Alert Rule Routes
    Route::apiResource('alert-rules', AlertRuleController::class);

    // Webhook Endpoint Routes
    Route::apiResource('webhooks', WebhookEndpointController::class);

    // Alert History
    Route::get('/alerts', [AlertController::class, 'index']);

    // Webhook Delivery Logs + Manual Resend
    Route::get('/webhook-deliveries', [WebhookDeliveryController::class, 'index']);
    Route::post('/webhook-deliveries/{delivery}/resend', [WebhookDeliveryController::class, 'resend']);
});