<?php

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\InvoiceRepository;
use App\Models\Invoice;
use Illuminate\Support\Collection;

class EloquentInvoiceRepository implements InvoiceRepository
{
    public function latestForProvider(?int $providerId, int $limit = 10): Collection
    {
        return Invoice::with(['subscription.patient.user', 'subscription.product'])
            ->when($providerId, fn ($q) => $q->where('provider_id', $providerId))
            ->latest()
            ->limit($limit)
            ->get();
    }
}
