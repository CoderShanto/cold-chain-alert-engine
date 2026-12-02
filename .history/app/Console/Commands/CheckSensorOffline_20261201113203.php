<?php

namespace App\Console\Commands;

use App\Models\Alert;
use App\Models\Reading;
use App\Models\Sensor;
use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use App\Jobs\DeliverWebhook;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CheckSensorOffline extends Command
{
    protected $signature = 'sensors:check-offline';

    protected $description = 'Detect sensors with no readings within their offline threshold and dispatch sensor.offline events';

    public function handle(): void
    {
        $sensors = Sensor::where('is_active', true)->get();
        $now = now();
        $offlineCount = 0;

        foreach ($sensors as $sensor) {
            $latestReading = Reading::where('sensor_id', $sensor->id)
                ->latest('timestamp')
                ->first();

            // যদি কোনো রিডিং না থাকে, অথবা threshold-এর বেশি সময় হয়ে থাকে → অফলাইন
            if (!$latestReading || $now->diffInMinutes($latestReading->timestamp) > $sensor->offline_after_minutes) {
                $this->dispatchOfflineEvent($sensor);
                $offlineCount++;
            }
        }

        $this->info("Offline check complete. {$offlineCount} sensor(s) marked offline.");
    }

    protected function dispatchOfflineEvent(Sensor $sensor): void
    {
        // Duplicate prevention: ইতিমধ্যে একটি unresolved offline ইভেন্ট থাকলে আর পাঠাব না
        $alreadyNotified = WebhookEvent::where('tenant_id', $sensor->tenant_id)
            ->where('event_type', 'sensor.offline')
            ->whereJsonContains('payload->data->sensor_id', $sensor->sensor_id)
            ->where('created_at', '>=', now()->subMinutes($sensor->offline_after_minutes))
            ->exists();

        if ($alreadyNotified) {
            return;
        }

        $eventId = 'evt_' . Str::lower(Str::random(20));

        $event = WebhookEvent::create([
            'tenant_id' => $sensor->tenant_id,
            'event_id' => $eventId,
            'event_type' => 'sensor.offline',
            'payload' => [
                'id' => $eventId,
                'type' => 'sensor.offline',
                'created_at' => now()->toIso8601String(),
                'tenant_id' => $sensor->tenant_id,
                'data' => [
                    'sensor_id' => $sensor->sensor_id,
                    'name' => $sensor->name,
                    'offline_after_minutes' => $sensor->offline_after_minutes,
                ],
            ],
        ]);

        $endpoints = WebhookEndpoint::where('tenant_id', $sensor->tenant_id)
            ->where('is_active', true)
            ->get()
            ->filter(fn($e) => in_array('sensor.offline', $e->subscribed_events ?? []));

        foreach ($endpoints as $endpoint) {
            DeliverWebhook::dispatch($event, $endpoint);
        }
    }
}