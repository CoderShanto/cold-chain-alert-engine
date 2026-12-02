<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\AlertRule;
use App\Models\Reading;
use App\Models\Sensor;
use App\Models\WebhookEvent;
use App\Jobs\DeliverWebhook;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AlertEngineService
{
    public function evaluate(Sensor $sensor, Reading $reading): void
    {
        // এই sensor-এর সব active rules নিয়ে আসি
        $rules = AlertRule::where('sensor_id', $sensor->id)
            ->where('is_active', true)
            ->get();

        foreach ($rules as $rule) {
            $this->evaluateRule($sensor, $rule, $reading);
        }
    }

    protected function evaluateRule(Sensor $sensor, AlertRule $rule, Reading $reading): void
    {
        // 1. চেক করি reading rule ভঙ্গ করছে কিনা
        $isBreached = $this->isConditionBreached($reading->value, $rule->condition, $rule->threshold);

        // 2. এই rule-এর জন্য বর্তমান active alert খুঁজি
        $activeAlert = Alert::where('sensor_id', $sensor->id)
            ->where('alert_rule_id', $rule->id)
            ->where('state', 'ALERTING')
            ->first();

        if ($isBreached) {
            $this->handleBreach($sensor, $rule, $reading, $activeAlert);
        } else {
            $this->handleRecovery($sensor, $rule, $reading, $activeAlert);
        }
    }

    protected function isConditionBreached(float $value, string $condition, float $threshold): bool
    {
        if ($condition === '>') {
            return $value > $threshold;
        }
        if ($condition === '<') {
            return $value < $threshold;
        }
        return false;
    }

    protected function handleBreach(Sensor $sensor, AlertRule $rule, Reading $reading, ?Alert $activeAlert): void
    {
        // যদি ইতিমধ্যে ALERTING থাকে, কিছু করার নেই (duplicate webhook আটকানো)
        if ($activeAlert) {
            return;
        }

        // নতুন breach - duration চেক করতে হবে
        if ($rule->duration_minutes === 0) {
            // Duration 0 হলে সাথে সাথে ALERTING
            $this->triggerAlert($sensor, $rule, $reading);
            return;
        }

        // Duration > 0 হলে চেক করি গত duration_minutes ধরে condition ভঙ্গ হচ্ছে কিনা
        $breachStartTime = $reading->timestamp->copy()->subMinutes($rule->duration_minutes);

        // এই সময়ের মধ্যে সব readings নিয়ে আসি (ordered by timestamp)
        $recentReadings = Reading::where('sensor_id', $sensor->id)
            ->where('timestamp', '>=', $breachStartTime)
            ->where('timestamp', '<=', $reading->timestamp)
            ->orderBy('timestamp')
            ->get();

        // চেক করি সব readings condition ভঙ্গ করছে কিনা
        $allBreached = $recentReadings->every(function ($r) use ($rule) {
            return $this->isConditionBreached($r->value, $rule->condition, $rule->threshold);
        });

        // এবং কমপক্ষে একটি reading duration-এর শুরুতে আছে
        if ($allBreached && $recentReadings->count() > 0) {
            $this->triggerAlert($sensor, $rule, $reading);
        }
    }

    protected function triggerAlert(Sensor $sensor, AlertRule $rule, Reading $reading): void
    {
        // Alert রেকর্ড তৈরি
        $alert = Alert::create([
            'tenant_id' => $sensor->tenant_id,
            'sensor_id' => $sensor->id,
            'alert_rule_id' => $rule->id,
            'state' => 'ALERTING',
            'started_at' => $reading->timestamp,
            'trigger_value' => $reading->value,
        ]);

        // Webhook Event তৈরি এবং Queue-তে পাঠানো
        $this->dispatchWebhookEvent($sensor->tenant_id, 'alert.triggered', [
            'sensor_id' => $sensor->sensor_id,
            'rule_id' => $rule->id,
            'value' => $reading->value,
            'threshold' => $rule->threshold,
        ]);
    }

    protected function handleRecovery(Sensor $sensor, AlertRule $rule, Reading $reading, ?Alert $activeAlert): void
    {
        // যদি ALERTING থাকে এবং এখন condition ভঙ্গ হচ্ছে না → RESOLVED
        if ($activeAlert) {
            $activeAlert->update([
                'state' => 'RESOLVED',
                'ended_at' => $reading->timestamp,
            ]);

            // Webhook Event
            $this->dispatchWebhookEvent($sensor->tenant_id, 'alert.resolved', [
                'sensor_id' => $sensor->sensor_id,
                'rule_id' => $rule->id,
                'value' => $reading->value,
                'threshold' => $rule->threshold,
            ]);
        }
    }

    protected function dispatchWebhookEvent(int $tenantId, string $eventType, array $data): void
    {
        $eventId = 'evt_' . Str::lower(Str::random(20));

        $event = WebhookEvent::create([
            'tenant_id' => $tenantId,
            'event_id' => $eventId,
            'event_type' => $eventType,
            'payload' => [
                'id' => $eventId,
                'type' => $eventType,
                'created_at' => now()->toIso8601String(),
                'tenant_id' => $tenantId,
                'data' => $data,
            ],
        ]);

        // এই tenant-এর সব active webhook endpoints-এ পাঠানো
        $endpoints = \App\Models\WebhookEndpoint::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereJsonContains('subscribed_events', $eventType)
            ->get();

        foreach ($endpoints as $endpoint) {
            DeliverWebhook::dispatch($event, $endpoint);
        }
    }
}