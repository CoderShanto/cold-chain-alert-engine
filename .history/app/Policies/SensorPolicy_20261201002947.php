<?php

namespace App\Policies;

use App\Models\Sensor;
use App\Models\User;

class SensorPolicy
{
    // Staff এবং Owner উভয়েই সেন্সর দেখতে পারবে
    public function viewAny(User $user): bool
    {
        return true; 
    }

    // শুধুমাত্র Owner সেন্সর তৈরি করতে পারবে
    public function create(User $user): bool
    {
        $tenant = request()->attributes->get('tenant');
        if (!$tenant) return false;
        
        return $user->getRoleForTenant($tenant) === 'owner';
    }

    // শুধুমাত্র Owner সেন্সর আপডেট করতে পারবে
    public function update(User $user, Sensor $sensor): bool
    {
        $tenant = request()->attributes->get('tenant');
        if (!$tenant) return false;

        return $user->getRoleForTenant($tenant) === 'owner';
    }

    // শুধুমাত্র Owner সেন্সর ডিলিট করতে পারবে
    public function delete(User $user, Sensor $sensor): bool
    {
        $tenant = request()->attributes->get('tenant');
        if (!$tenant) return false;

        return $user->getRoleForTenant($tenant) === 'owner';
    }
}