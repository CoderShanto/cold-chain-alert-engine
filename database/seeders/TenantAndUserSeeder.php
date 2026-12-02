<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TenantAndUserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Tenant
        $tenant = Tenant::create([
            'name' => 'Demo Pharmacy',
            'slug' => 'demo-pharmacy',
        ]);

        // 2. Create Owner User
        $owner = User::create([
            'name' => 'Owner User',
            'email' => 'owner@demo.com',
            'password' => Hash::make('password'),
        ]);
        $owner->tenants()->attach($tenant->id, ['role' => 'owner']);

        // 3. Create Staff User
        $staff = User::create([
            'name' => 'Staff User',
            'email' => 'staff@demo.com',
            'password' => Hash::make('password'),
        ]);
        $staff->tenants()->attach($tenant->id, ['role' => 'staff']);
    }
}
