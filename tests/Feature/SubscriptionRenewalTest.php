<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use App\Jobs\SendRenewalEmail;
use App\Models\{
    User, Provider, Location, Product, Patient, Subscription, Inventory, Invoice, Payment, InventoryMovement
};

class SubscriptionRenewalTest extends TestCase
{
    use RefreshDatabase;

    private function seedMinimalGraph(): array
    {
        // Provider + location
        $provider = Provider::create([
            'name'            => 'Apex Surgery',
            'type'            => \App\Enums\ProviderType::Organization->value,
            'contact_person'  => 'Dr. Smith',
            'email'           => 'contact@apexsurgery.com',
            'phone'           => '1234567890',
            'address'         => json_encode(['line1' => '123 Main', 'city' => 'NYC']),
            'license_number'  => 'LIC-001',
            'tax_id'          => 'TAX-001',
            'status'          => 'active',
        ]);

        $location = Location::create([
            'provider_id'      => $provider->id,
            'name'             => 'Apex Main',
            'email'            => 'main@apexsurgery.com',
            'phone'            => '1234567890',
            'line1'            => '123 Main Street',
            'line2'            => null,
            'city'             => 'Mumbai',
            'state'            => 'MH',
            'postal_code'      => '400053',
            'country_code'     => 'IN',
            'is_primary'       => true,
            'status'           => 'active',
        ]);

        // User (provider_owner)
        $user = User::create([
            'uuid'     => (string) Str::uuid(),       // ensure NOT NULL uuid
            'name'     => 'Owner Apex',
            'email'    => 'owner@apex.com',
            'password' => bcrypt('password'),
            //'role'     => 'provider_owner',           // optional if you don’t enforce roles
        ]);

        $provider->owner_user_id = $user->id;
        $provider->save();

        // (Optional) to also show roles:
        if (class_exists(UserRole::class)) {
            UserRole::create([
                'user_id' => $user->id,
                'role'    => 'provider_owner',
                'status'  => 'active',
            ]);
        }

        // Product
        $product = Product::create([
            'name' => 'HSL Recover+',
            'sku' => 'HSL-R+',
            'description' => 'Recovery supplement',
            'image_url' => null,
            'unit_label' => 'bottle',
            'is_taxable' => false,
            'archived' => false,
            'attributes' => json_encode([]),
        ]);

        // explicit staff assignment
        /*if (class_exists(\App\Models\StaffAssignment::class)) {
            \App\Models\StaffAssignment::create([
                'uuid'        => (string) Str::uuid(),
                'user_id'     => $user->id,
                'provider_id' => $provider->id,
                'location_id' => $location->id,
                'is_active'      => true,
            ]);
        }*/

        // Patient's user (holds name/email/phone)
        $patientUser = User::create([
            'uuid'     => (string) Str::uuid(),
            'name'     => 'Jane Patient',
            'email'    => 'jane@example.com',
            'password' => bcrypt('password'),
        ]);
        
        // Patient
        $patient = Patient::create([
            'user_id'             => $patientUser->id,
            'primary_provider_id' => $provider->id,
            'phone'            => '5550001111',
            'gender'              => 'female',
            'surgery_date'     => now()->toDateString(),
            'dob'                 => null,
            'code'                => null,
            'status'              => 'active',
            'ship_line1'          => '456 Side Street',
            'ship_line2'          => null,
            'ship_city'           => 'Mumbai',
            'ship_state'          => 'MH',
            'ship_postal_code'    => '400053',
            'ship_country_code'   => 'IN',
        ]);

        // Subscription (active)
        $subscription = Subscription::create([
            'uuid'                 => (string) Str::uuid(),
            'patient_id'           => $patient->id,
            'product_id'           => $product->id,
            'surgery_date'         => $patient->surgery_date ?? now()->toDateString(),
            'duration_months'      => 4,
            'qty'                  => 1,
            'unit_price_cents'     => 1500,
            'discount_type'        => null,
            'discount_value_cents' => 0,
            'discount_value_bps'   => 0,
            'next_renewal_date'    => now()->toDateString(),
            'status'               => \App\Enums\SubscriptionStatus::Active,
        ]);

        // Inventory with stock
        $inventory = Inventory::create([
            'provider_id' => $provider->id,
            'location_id' => $location->id,
            'product_id' => $product->id,
            'on_hand' => 5,
            'low_stock_threshold' => 1,
        ]);

        return compact('user', 'subscription', 'inventory', 'provider', 'location', 'product', 'patient');
    }

    public function test_processes_a_monthly_renewal_happy_path(): void
    {
        $this->withoutExceptionHandling();
        Queue::fake();

        extract($this->seedMinimalGraph());

        $this->actingAs($user);

        $resp = $this->postJson('/api/v1/renewals', [
            'subscription_id' => (string) $subscription->uuid,
        ]);

        $resp->assertOk()
             ->assertJsonPath('data.status', 'paid');

        $invoice = Invoice::where('subscription_id', $subscription->id)->first();
        $this->assertNotNull($invoice);
        $this->assertEquals('paid', $invoice->status);

        $payment = Payment::where('invoice_id', $invoice->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals('succeeded', $payment->status);

        $inventory->refresh();
        $this->assertEquals(4, $inventory->on_hand);

       $movement = \App\Models\InventoryMovement::where([
            'inventory_id' => $inventory->id,
            'product_id'   => $subscription->product_id,
            'location_id'  => $location->id,
            'reason'       => 'renewal',
            'source_type'  => 'invoices',
            'source_id'    => $invoice->id,
        ])->first();

        $this->assertNotNull($movement);
        $this->assertEquals(-1 * $subscription->qty, $movement->quantity_delta);

        $this->assertNotNull($movement);
        $this->assertEquals(-1 * $subscription->qty, $movement->quantity_delta);

        Queue::assertPushed(SendRenewalEmail::class, fn($job) => $job->invoice->id === $invoice->id);
    }

    public function test_fails_when_stock_is_insufficient(): void
    {
        Queue::fake();

        extract($this->seedMinimalGraph());

        $inventory->on_hand = 0;
        $inventory->save();

        $this->actingAs($user);

        $resp = $this->postJson('/api/v1/renewals', [
            'subscription_id' => (string) $subscription->uuid,
        ]);

        $resp->assertStatus(422)
             ->assertSee('Insufficient stock');

        $this->assertNull(Invoice::where('subscription_id', $subscription->id)->first());
        Queue::assertNotPushed(SendRenewalEmail::class);
    }
}
