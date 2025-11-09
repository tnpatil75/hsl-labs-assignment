<?php

namespace App\Actions\Demo;

use App\Contracts\Repositories\{
    ProviderRepository,
    SubscriptionRepository,
    InventoryRepository,
    InvoiceRepository,
    PaymentRepository
};
use App\Support\ViewModels\DashboardViewModel;
use Illuminate\Contracts\Auth\Authenticatable;

class GetDashboardData
{
    public function __construct(
        private readonly ProviderRepository $providers,
        private readonly SubscriptionRepository $subscriptions,
        private readonly InventoryRepository $inventories,
        private readonly InvoiceRepository $invoices,
        private readonly PaymentRepository $payments,
    ) {}

    public function handle(?Authenticatable $user): DashboardViewModel
    {
        $provider   = $this->providers->resolveForUser($user);
        $providerId = $provider?->id;

        return new DashboardViewModel(
            provider: $provider,
            subscriptions: $this->subscriptions->latestForProvider($providerId, 10),
            inventories:   $this->inventories->latestForProvider($providerId, 10),
            invoices:      $this->invoices->latestForProvider($providerId, 10),
            payments:      $this->payments->latestForProvider($providerId, 10),
        );
    }
}
