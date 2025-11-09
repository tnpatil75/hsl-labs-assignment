<?php

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\SubscriptionRepository;
use App\Models\Subscription;
use Illuminate\Support\Collection;

class EloquentSubscriptionRepository implements SubscriptionRepository
{
    public function latestForProvider(?int $providerId, int $limit = 10): Collection
    {
        return Subscription::with(['patient.user', 'product'])
            ->when($providerId, fn ($q) => $q->where('provider_id', $providerId))
            ->latest()
            ->limit($limit)
            ->get();
    }
}
