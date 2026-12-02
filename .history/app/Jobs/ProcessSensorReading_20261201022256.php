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
    $sensor = Sensor::where('tenant_id', $this->tenantId)
                    ->where('sensor_id', $this->sensorId)
                    ->first();

    if (!$sensor) {
        return;
    }

    try {
        $reading = Reading::create([
            'tenant_id' => $this->tenantId,
            'sensor_id' => $sensor->id,
            'value' => $this->value,
            'timestamp' => $this->timestamp,
        ]);

        // Alert Engine কল করা
        $alertEngine = new \App\Services\AlertEngineService();
        $alertEngine->evaluate($sensor, $reading);

    } catch (\Exception $e) {
        // Duplicate entry হলে ignore
    }
}
}
