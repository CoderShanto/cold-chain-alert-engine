<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SimulateSensorReadings extends Command
{
    protected $signature = 'simulate:readings
                            {--sensor=fridge-01 : The sensor_id to simulate}
                            {--count=10 : Number of readings to send}
                            {--interval=2 : Seconds between readings}
                            {--key=test-secret-key-123 : Sensor API key}';

    protected $description = 'Simulate a cold-chain sensor sending readings to the ingestion API';

    public function handle(): void
    {
        $sensor = $this->option('sensor');
        $count = (int) $this->option('count');
        $interval = (int) $this->option('interval');
        $key = $this->option('key');

        $url = config('app.url') . '/api/readings';

        $this->info("🌡️  Simulating sensor [{$sensor}] → {$url}");
        $this->line("   Sending {$count} readings every {$interval}s...\n");

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $success = 0;
        $failed = 0;

        for ($i = 0; $i < $count; $i++) {
            // Random value: some normal (2-7), some breaching (>8)
            $value = round(random_int(20, 110) / 10, 1); // 2.0 to 11.0

            $payload = [
                'sensor_id' => $sensor,
                'value' => $value,
                'timestamp' => now()->subSeconds(($count - $i) * $interval)->toIso8601String(),
            ];

            $response = Http::timeout(5)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'X-Sensor-Key' => $key,
                ])
                ->post($url, $payload);

            if ($response->successful()) {
                $success++;
            } else {
                $failed++;
            }

            $bar->advance();

            if ($i < $count - 1) {
                sleep($interval);
            }
        }

        $bar->finish();
        $this->newLine();

        $this->info("✅ Sent: {$success}  |  ❌ Failed: {$failed}");
        $this->line("👉 Check phpMyAdmin (readings, alerts, webhook_events) and webhook.site!");
    }
}