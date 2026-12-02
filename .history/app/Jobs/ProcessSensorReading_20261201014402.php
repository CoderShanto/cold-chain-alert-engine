<?php

namespace App\Jobs;

use App\Models\Reading;
use App\Models\Sensor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessSensorReading implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $tenantId;
    protected $sensorId;
    protected $value;
    protected $timestamp;

    public function __construct($tenantId, $sensorId, $value, $timestamp)
    {
        $this->tenantId = $tenantId;
        $this->sensorId = $sensorId;
        $this->value = $value;
        $this->timestamp = $timestamp;
    }

    public function handle(): void
    {
        // 1. সেন্সরটি ওই টেন্যান্টের কিনা চেক করা (Security)
        $sensor = Sensor::where('tenant_id', $this->tenantId)
                        ->where('sensor_id', $this->sensorId)
                        ->first();

        if (!$sensor) {
            return; // সেন্সর না পেলে চুপচাপ বের হয়ে যাবে
        }

        // 2. রিডিং সেভ করা (Unique constraint ডুপ্লিকেট আটকাবে)
        try {
            Reading::create([
                'tenant_id' => $this->tenantId,
                'sensor_id' => $sensor->id,
                'value' => $this->value,
                'timestamp' => $this->timestamp,
            ]);
        } catch (\Exception $e) {
            // Duplicate entry হলে এখানে এরর আসবে, যা আমরা ইগনোর করব
        }
    }
}