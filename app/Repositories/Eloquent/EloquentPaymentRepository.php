<?php

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\PaymentRepository;
use App\Models\Payment;
use Illuminate\Support\Collection;

class EloquentPaymentRepository implements PaymentRepository
{
    public function latestForProvider(?int $providerId, int $limit = 10): Collection
    {
        return Payment::with(['invoice.subscription.patient.user'])
            ->when($providerId, fn ($q) => $q->where('provider_id', $providerId))
            ->latest()
            ->limit($limit)
            ->get();
    }
}
