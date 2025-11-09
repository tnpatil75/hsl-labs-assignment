<?php

namespace App\Support\ViewModels;

use Illuminate\Contracts\Support\Arrayable;

class DashboardViewModel implements Arrayable
{
    public function __construct(
        public readonly mixed $provider,
        public readonly mixed $subscriptions,
        public readonly mixed $inventories,
        public readonly mixed $invoices,
        public readonly mixed $payments,
    ) {}

    public function toArray(): array
    {
        return [
            'provider'      => $this->provider,
            'subscriptions' => $this->subscriptions,
            'inventories'   => $this->inventories,
            'invoices'      => $this->invoices,
            'payments'      => $this->payments,
        ];
    }
}
