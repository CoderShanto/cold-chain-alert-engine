<?php

namespace Tests\Feature;

use App\Models\Sensor;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SensorApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Tenant $tenant;
    private string $token;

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
    }

    public function test_cross_tenant_access_returns_404_not_403(): void
    {
        $otherTenant = Tenant::create([
            'name' => 'Other Tenant',
            'slug' => 'other-tenant',
        ]);

        $sensor = Sensor::create([
            'tenant_id' => $otherTenant->id,
            'sensor_id' => 'other-01',
            'name' => 'Other Sensor',
            'location' => 'Lab',
            'unit' => '°C',
            'offline_after_minutes' => 15,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'X-Tenant-ID' => $this->tenant->id,
            'Accept' => 'application/json',
        ])->getJson("/api/sensors/{$sensor->id}");

        $response->assertStatus(404);
    }

    public function test_sensor_status_endpoint(): void
    {
        Sensor::create([
            'tenant_id' => $this->tenant->id,
            'sensor_id' => 'fridge-01',
            'name' => 'Main Fridge',
            'location' => 'Ground Floor',
            'unit' => '°C',
            'offline_after_minutes' => 15,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'X-Tenant-ID' => $this->tenant->id,
            'Accept' => 'application/json',
        ])->getJson('/api/sensors/status');

        $response->assertStatus(200)
            ->assertJsonStructure(['data']);
    }
}