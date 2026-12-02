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

class DeliverWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // ১টি ইনিশিয়াল + ৫টি রিট্রাই = ৬টি অ্যাটেম্প্ট
    public $tries = 6;

    // Exponential backoff (সেকেন্ড): 10s, 30s, 60s, 120s, 300s
    public $backoff = [10, 30, 60, 120, 300];

    protected WebhookEvent $event;
    protected WebhookEndpoint $endpoint;

    public function __construct(WebhookEvent $event, WebhookEndpoint $endpoint)
    {
        $this->event = $event;
        $this->endpoint = $endpoint;
    }

    public function handle(): void
    {
        // ১. একই (event, endpoint) জোড়ার জন্য delivery রো খুঁজে না পেলে তৈরি করো
        $delivery = WebhookDelivery::firstOrCreate(
            [
                'webhook_event_id'    => $this->event->id,
                'webhook_endpoint_id' => $this->endpoint->id,
            ],
            [
                'tenant_id'     => $this->event->tenant_id,
                'status'        => 'pending',
                'attempt_count' => 0,
            ]
        );

        $attempt = $this->attempts();

        // ২. Exact bytes সাইন করো (যা পাঠানো হবে, ঠিক সেটাই)
        $payload   = json_encode($this->event->payload, JSON_UNESCAPED_SLASHES);
        $timestamp = now()->timestamp;
        $signature = hash_hmac('sha256', $payload, $this->endpoint->secret);

        $response = null;
        $error    = null;

        // ৩. HTTP কল (raw body পাঠানো, যাতে signature মিলে যায়)
        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Signature'  => $signature,
                    'X-Event-Id'   => $this->event->event_id,
                    'X-Timestamp'  => (string) $timestamp,
                ])
                ->send('POST', $this->endpoint->url, ['body' => $payload]);
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $success = $response && $response->successful();

        // ৪. একই রো আপডেট করো (attempt_count + next_retry_at)
        $delivery->update([
            'status'        => $success ? 'success' : 'failed',
            'response_code' => $response?->status(),
            'attempt_count' => $attempt,
            'last_error'    => $success ? null : ($error ?? 'Non-2xx response'),
            'next_retry_at' => $success ? null : now()->addSeconds($this->backoffFor($attempt)),
        ]);

        // ৫. ফেইল হলে throw → Laravel অটোমেটিক backoff দিয়ে রিট্রাই করবে
        if (!$success) {
            throw new \Exception($error ?? 'Webhook failed with status: ' . ($response?->status() ?? 'null'));
        }
    }

    protected function backoffFor(int $attempt): int
    {
        return $this->backoff[$attempt - 1] ?? end($this->backoff);
    }
}