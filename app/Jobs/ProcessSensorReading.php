<?php

namespace App\Jobs;

use App\Models\Reading;
use App\Models\Sensor;
use App\Services\AlertEngineService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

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

        if (! $sensor) {
            Log::warning('Sensor not found for reading processing.', [
                'tenant_id' => $this->tenantId,
                'sensor_id' => $this->sensorId,
            ]);

            return;
        }

        try {
            $reading = Reading::create([
                'tenant_id' => $this->tenantId,
                'sensor_id' => $sensor->id,
                'value' => $this->value,
                'timestamp' => $this->timestamp,
            ]);
        } catch (QueryException $e) {

            // Ignore only MySQL duplicate entry error.
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                Log::info('Duplicate sensor reading ignored.', [
                    'sensor_id' => $this->sensorId,
                    'timestamp' => $this->timestamp,
                ]);

                return;
            }

            throw $e;
        }

        // Do not silently swallow Alert Engine exceptions.
        $alertEngine = app(AlertEngineService::class);

        $alertEngine->evaluate($sensor, $reading);
    }
}
