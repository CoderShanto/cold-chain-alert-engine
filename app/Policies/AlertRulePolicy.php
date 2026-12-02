<?php

namespace App\Policies;

use App\Models\AlertRule;
use App\Models\User;

class AlertRulePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        $tenant = request()->attributes->get('tenant');
        if (! $tenant) {
            return false;
        }

        return $user->tenants()
            ->where('tenant_id', $tenant->id)
            ->wherePivot('role', 'owner')
            ->exists();
    }

    public function update(User $user, AlertRule $alertRule): bool
    {
        return $user->tenants()
            ->where('tenant_id', $alertRule->tenant_id)
            ->wherePivot('role', 'owner')
            ->exists();
    }

    public function delete(User $user, AlertRule $alertRule): bool
    {
        return $user->tenants()
            ->where('tenant_id', $alertRule->tenant_id)
            ->wherePivot('role', 'owner')
            ->exists();
    }
}
