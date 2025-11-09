<?php

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\InventoryRepository;
use App\Models\Inventory;
use Illuminate\Support\Collection;

class EloquentInventoryRepository implements InventoryRepository
{
    public function latestForProvider(?int $providerId, int $limit = 10): Collection
    {
        return Inventory::with(['product', 'location'])
            ->when($providerId, fn ($q) => $q->where('provider_id', $providerId))
            ->latest()
            ->limit($limit)
            ->get();
    }
}
