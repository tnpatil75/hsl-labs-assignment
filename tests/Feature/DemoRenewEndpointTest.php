<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\{User, Subscription};
use Carbon\Carbon;

class DemoRenewEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->seed(\Database\Seeders\DemoSeeder::class);
    }

    public function test_provider_owner_can_trigger_renew_and_gets_redirect_with_flash(): void
    {
        $providerUser = User::where('email', 'provider@example.com')->firstOrFail();
        $this->actingAs($providerUser);

        $subscription = Subscription::firstOrFail();
        $subscription->update(['next_renewal_at' => Carbon::now()->subMinute(), 'completed_at' => null]);

        $resp = $this->post(route('demo.renew', $subscription));
        $resp->assertRedirect(route('demo.index'))
             ->assertSessionHas('status');

        $subscription->refresh();
        $this->assertNotNull($subscription->last_renewed_at);
    }

    public function test_guest_cannot_access_renew(): void
    {
        $subscription = Subscription::firstOrFail();
        $this->post(route('demo.renew', $subscription))
             ->assertRedirect('/login'); // default auth redirect
    }
}
