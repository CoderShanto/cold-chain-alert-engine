<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $staff;
    private Tenant $tenant;
    private string $ownerToken;
    private string $staffToken;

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

        $this->staff = User::create([
            'name' => 'Staff',
            'email' => 'staff@test.com',
            'password' => bcrypt('password'),
        ]);
        $this->staff->tenants()->attach($this->tenant->id, ['role' => 'staff']);

        $this->ownerToken = $this->owner->createToken('test')->plainTextToken;
        $this->staffToken = $this->staff->createToken('test')->plainTextToken;
    }

    public function test_login_returns_token(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'owner@test.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $response = $this->getJson('/api/sensors');

        $response->assertStatus(401);
    }

    public function test_owner_can_create_sensor(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->ownerToken,
            'X-Tenant-ID' => $this->tenant->id,
            'Accept' => 'application/json',
        ])->postJson('/api/sensors', [
            'sensor_id' => 'test-01',
            'name' => 'Test Sensor',
            'location' => 'Lab',
            'unit' => '°C',
            'offline_after_minutes' => 15,
        ]);

        $response->assertStatus(201);
    }

    public function test_staff_cannot_create_sensor(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->staffToken,
            'X-Tenant-ID' => $this->tenant->id,
            'Accept' => 'application/json',
        ])->postJson('/api/sensors', [
            'sensor_id' => 'test-02',
            'name' => 'Test Sensor',
            'location' => 'Lab',
            'unit' => '°C',
            'offline_after_minutes' => 15,
        ]);

        $response->assertStatus(403);
    }

    public function test_staff_can_view_sensors(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->staffToken,
            'X-Tenant-ID' => $this->tenant->id,
            'Accept' => 'application/json',
        ])->getJson('/api/sensors');

        $response->assertStatus(200);
    }

    public function test_missing_tenant_header_returns_400(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->ownerToken,
            'Accept' => 'application/json',
        ])->getJson('/api/sensors');

        $response->assertStatus(400);
    }
}