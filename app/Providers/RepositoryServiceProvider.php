<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use App\Contracts\Repositories\{
    ProviderRepository,
    SubscriptionRepository,
    InventoryRepository,
    InvoiceRepository,
    PaymentRepository,
    DashboardMetricsRepository
};

use App\Repositories\Eloquent\{
    EloquentProviderRepository,
    EloquentSubscriptionRepository,
    EloquentInventoryRepository,
    EloquentInvoiceRepository,
    EloquentPaymentRepository,
    EloquentDashboardMetricsRepository
};

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Interface → Implementation bindings
        $this->app->bind(ProviderRepository::class, EloquentProviderRepository::class);
        $this->app->bind(SubscriptionRepository::class, EloquentSubscriptionRepository::class);
        $this->app->bind(InventoryRepository::class, EloquentInventoryRepository::class);
        $this->app->bind(InvoiceRepository::class, EloquentInvoiceRepository::class);
        $this->app->bind(PaymentRepository::class, EloquentPaymentRepository::class);
        $this->app->bind(DashboardMetricsRepository::class, EloquentDashboardMetricsRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
