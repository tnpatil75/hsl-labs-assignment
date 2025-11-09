<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use App\Models\User;
use App\Models\Subscription;
use App\Models\StaffAssignment;

class SubscriptionPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Migrate + seed demo data
        $this->artisan('migrate');
        $this->seed(\Database\Seeders\DemoSeeder::class);
    }

    public function test_provider_owner_can_renew(): void
    {
        $subscription = Subscription::with('patient')->firstOrFail();
        $owner = User::where('email', 'provider@example.com')->firstOrFail();

        $this->assertTrue(Gate::forUser($owner)->allows('renew', $subscription));
    }

    public function test_assigned_staff_can_renew(): void
    {
        $subscription = Subscription::with('patient')->firstOrFail();
        $providerId = $subscription->provider_id ?: optional($subscription->patient)->primary_provider_id;

        $staff = User::where('email', 'staff@example.com')->firstOrFail();

        // Ensure active assignment for this provider (DemoSeeder likely added one; this is idempotent)
        StaffAssignment::updateOrCreate(
            ['user_id' => $staff->id, 'provider_id' => $providerId],
            ['is_active' => true]
        );

        $this->assertTrue(Gate::forUser($staff)->allows('renew', $subscription));
    }

    public function test_unrelated_user_cannot_renew(): void
    {
        $subscription = Subscription::with('patient')->firstOrFail();
        $stranger = User::factory()->create([
            'email' => 'stranger@example.com',
            'role'  => 'staff',
        ]);

        $this->assertFalse(Gate::forUser($stranger)->allows('renew', $subscription));
    }
}
