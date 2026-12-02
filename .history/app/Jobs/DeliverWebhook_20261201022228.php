<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeliverWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;
    public $backoff = [10, 30, 60, 120, 300]; // Exponential backoff (seconds)

    protected WebhookEvent $event;
    protected WebhookEndpoint $endpoint;

    public function __construct(WebhookEvent $event, WebhookEndpoint $endpoint)
    {
        $this->event = $event;
        $this->endpoint = $endpoint;
    }

    public function handle(): void
    {
        $payload = json_encode($this->event->payload);
        $timestamp = now()->timestamp;
        $signature = hash_hmac('sha256', $payload, $this->endpoint->secret);

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'X-Signature' => $signature,
                    'X-Event-Id' => $this->event->event_id,
                    'X-Timestamp' => $timestamp,
                ])
                ->post($this->endpoint->url, $this->event->payload);

            WebhookDelivery::create([
                'tenant_id' => $this->event->tenant_id,
                'webhook_event_id' => $this->event->id,
                'webhook_endpoint_id' => $this->endpoint->id,
                'status' => $response->successful() ? 'success' : 'failed',
                'response_code' => $response->status(),
                'attempt_count' => 1,
            ]);

        } catch (\Exception $e) {
            Log::error('Webhook delivery failed', [
                'event_id' => $this->event->event_id,
                'error' => $e->getMessage(),
            ]);

            WebhookDelivery::create([
                'tenant_id' => $this->event->tenant_id,
                'webhook_event_id' => $this->event->id,
                'webhook_endpoint_id' => $this->endpoint->id,
                'status' => 'failed',
                'response_code' => null,
                'attempt_count' => 1,
                'last_error' => $e->getMessage(),
            ]);

            throw $e; // Retry হবে
        }
    }
}