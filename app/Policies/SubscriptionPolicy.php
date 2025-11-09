<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Subscription;
use App\Models\Provider;
use App\Models\StaffAssignment;

class SubscriptionPolicy
{
    /**
     * A user can renew a subscription if they belong to the subscription's provider:
     *  - provider owner (providers.owner_user_id = user.id), OR
     *  - provider user (users.provider_id = subscription.provider_id), OR
     *  - active staff assignment on that provider (staff_assignments.is_active = true).
     */
    public function renew(User $user, Subscription $subscription): bool
    {
        // Ensure patient->primary_provider_id is available as fallback
        $subscription->loadMissing('patient:id,primary_provider_id');

        $providerId = $subscription->provider_id
            ?: optional($subscription->patient)->primary_provider_id;

        if (! $providerId) {
            return false;
        }

        // (1) Provider owner
        $ownsProvider = Provider::whereKey($providerId)
            ->where('owner_user_id', $user->id)
            ->exists();
        if ($ownsProvider) {
            return true;
        }

        // (2) Provider user (direct association on users.provider_id)
        if (!empty($user->provider_id) && (int)$user->provider_id === (int)$providerId) {
            return true;
        }

        // (3) Active staff assignment (NO ends_at checks)
        $assigned = StaffAssignment::query()
            ->where('user_id', $user->id)
            ->where('provider_id', $providerId)
            ->where('is_active', true)
            ->exists();
        if ($assigned) {
            return true;
        }

        // (Optional) Admin override
        if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return true;
        }

        return false;
    }
}
