<?php

namespace Tests\Feature;

use App\Models\SensorApiKey;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WebhookEndpoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Tenant $tenant;
    private string $token;
    private string $apiKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Test Tenant',
            'slug' => 'test-tenant',
        ]);

        $this->owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@test.com',
            'password' => bcrypt('password'),
        ]);
        $this->owner->tenants()->attach($this->tenant->id, ['role' => 'owner']);
        $this->token = $this->owner->createToken('test')->plainTextToken;

        $this->apiKey = 'test-api-key-123';
        SensorApiKey::create([
            'tenant_id' => $this->tenant->id,
            'key_hash' => hash('sha256', $this->apiKey),
        ]);
    }

    public function test_reading_requires_api_key(): void
    {
        $response = $this->postJson('/api/readings', [
            'sensor_id' => 'fridge-01',
            'value' => 9.0,
            'timestamp' => now()->subMinutes(1)->toIso8601String(),
        ]);

        $response->assertStatus(401);
    }

    public function test_reading_with_invalid_key_fails(): void
    {
        $response = $this->withHeaders([
            'X-Sensor-Key' => 'wrong-key',
            'Accept' => 'application/json',
        ])->postJson('/api/readings', [
            'sensor_id' => 'fridge-01',
            'value' => 9.0,
            'timestamp' => now()->subMinutes(1)->toIso8601String(),
        ]);

        $response->assertStatus(401);
    }

    public function test_webhook_endpoint_secret_is_hidden(): void
    {
        WebhookEndpoint::create([
            'tenant_id' => $this->tenant->id,
            'url' => 'https://webhook.site/test',
            'secret' => 'super-secret-key-12345',
            'subscribed_events' => ['alert.triggered'],
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'X-Tenant-ID' => $this->tenant->id,
            'Accept' => 'application/json',
        ])->getJson('/api/webhooks');

        $response->assertStatus(200)
            ->assertJsonMissing(['secret']);
    }

    public function test_ssrf_blocks_private_urls(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'X-Tenant-ID' => $this->tenant->id,
            'Accept' => 'application/json',
        ])->postJson('/api/webhooks', [
            'url' => 'http://127.0.0.1/admin',
            'secret' => 'test-secret-12345',
            'subscribed_events' => ['alert.triggered'],
        ]);

        $response->assertStatus(422);
    }

    public function test_ssrf_blocks_localhost(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'X-Tenant-ID' => $this->tenant->id,
            'Accept' => 'application/json',
        ])->postJson('/api/webhooks', [
            'url' => 'http://localhost/secret',
            'secret' => 'test-secret-12345',
            'subscribed_events' => ['alert.triggered'],
        ]);

        $response->assertStatus(422);
    }
}