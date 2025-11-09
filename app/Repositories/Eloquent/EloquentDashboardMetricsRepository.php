<?php

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\DashboardMetricsRepository;
use App\Models\Patient;
use App\Models\Product;
use App\Models\Inventory;
use App\Models\Subscription;
use DateTimeInterface;

class EloquentDashboardMetricsRepository implements DashboardMetricsRepository
{
    public function countPatientsForProvider(?int $providerId): int
    {
        // Patient model uses primary_provider_id (not provider_id)
        return $providerId
            ? Patient::where('primary_provider_id', $providerId)->count()
            : Patient::count();
    }

    public function countProductsForProvider(?int $providerId): int
    {
        return $providerId
            ? Product::where('provider_id', $providerId)->count()
            : Product::count();
    }

    public function sumOnHandForProvider(?int $providerId): int
    {
        return (int) (
            $providerId
                ? Inventory::where('provider_id', $providerId)->sum('on_hand')
                : Inventory::sum('on_hand')
        );
    }

    public function countPendingRenewalsForProvider(?int $providerId, ?DateTimeInterface $asOf = null): int
    {
        $asOf = $asOf ?: now();

        $q = Subscription::query()
            ->when($providerId, fn ($q) => $q->where('provider_id', $providerId))
            ->whereNull('completed_at')
            ->whereNotNull('next_renewal_at')
            ->where('next_renewal_at', '<=', $asOf);

        if (enum_exists(\App\Enums\SubscriptionStatus::class)) {
            $q->where('status', \App\Enums\SubscriptionStatus::Active);
        } else {
            $q->where('status', 'active');
        }

        return $q->count();
    }
}
