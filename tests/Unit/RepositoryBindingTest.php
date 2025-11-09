<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;

class RepositoryBindingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Migrate & seed demo data first
        $this->artisan('migrate');
        $this->seed(\Database\Seeders\DemoSeeder::class);

        // Authenticate as provider owner so any provider-scoped logic works
        $providerUser = User::where('email', 'provider@example.com')->firstOrFail();
        $this->actingAs($providerUser);
    }

    public function test_dashboard_metrics_repository_is_bound_and_returns_counts(): void
    {
        $repo = app(\App\Contracts\Repositories\DashboardMetricsRepository::class);
        $this->assertInstanceOf(\App\Repositories\Eloquent\EloquentDashboardMetricsRepository::class, $repo);

        $vm = app(\App\Actions\Demo\GetDashboardData::class)->handle(auth()->user());
        $providerId = optional($vm->provider)->id;

        $this->assertIsInt($repo->countPatientsForProvider($providerId));
        $this->assertIsInt($repo->countProductsForProvider($providerId));
        $this->assertIsInt($repo->sumOnHandForProvider($providerId));
        $this->assertIsInt($repo->countPendingRenewalsForProvider($providerId));
    }
}
