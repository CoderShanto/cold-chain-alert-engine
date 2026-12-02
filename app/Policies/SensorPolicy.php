<?php

namespace App\Policies;

use App\Models\Sensor;
use App\Models\User;

class SensorPolicy
{
    // Staff এবং Owner উভয়েই সেন্সর লিস্ট দেখতে পারবে
    public function viewAny(User $user): bool
    {
        return true;
    }

    // শুধুমাত্র Owner সেন্সর তৈরি করতে পারবে
    public function create(User $user): bool
    {
        // হেডার থেকে টেন্যান্ট আইডি নেওয়া
        $tenantId = request()->header('X-Tenant-ID');
        if (! $tenantId) {
            return false;
        }

        // চেক করা ইউজারটি ওই টেন্যান্টের 'owner' কিনা
        return $user->tenants()
            ->where('tenant_id', $tenantId)
            ->wherePivot('role', 'owner')
            ->exists();
    }

    // শুধুমাত্র Owner সেন্সর আপডেট করতে পারবে
    public function update(User $user, Sensor $sensor): bool
    {
        return $user->tenants()
            ->where('tenant_id', $sensor->tenant_id)
            ->wherePivot('role', 'owner')
            ->exists();
    }

    // শুধুমাত্র Owner সেন্সর ডিলিট করতে পারবে
    public function delete(User $user, Sensor $sensor): bool
    {
        return $user->tenants()
            ->where('tenant_id', $sensor->tenant_id)
            ->wherePivot('role', 'owner')
            ->exists();
    }
}
