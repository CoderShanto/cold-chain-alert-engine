<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WebhookEndpoint;

class WebhookEndpointPolicy
{
    // Owner এবং Staff উভয়েই দেখতে পারবে
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, WebhookEndpoint $webhook): bool
    {
        return true;
    }

    // শুধুমাত্র Owner তৈরি, আপডেট এবং ডিলিট করতে পারবে
    public function create(User $user): bool
    {
        $tenant = request()->attributes->get('tenant');
        if (! $tenant) {
            return false;
        }

        return $user->tenants()->where('tenant_id', $tenant->id)->wherePivot('role', 'owner')->exists();
    }

    public function update(User $user, WebhookEndpoint $webhook): bool
    {
        return $user->tenants()->where('tenant_id', $webhook->tenant_id)->wherePivot('role', 'owner')->exists();
    }

    public function delete(User $user, WebhookEndpoint $webhook): bool
    {
        return $user->tenants()->where('tenant_id', $webhook->tenant_id)->wherePivot('role', 'owner')->exists();
    }
}
