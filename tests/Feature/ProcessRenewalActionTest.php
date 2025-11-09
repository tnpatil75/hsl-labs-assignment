<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use App\Actions\Billing\ProcessRenewal;
use App\Support\DTOs\RenewSubscriptionDto;
use App\Events\InvoicePaid;
use App\Models\{User, Provider, Subscription, Inventory, Invoice, Payment};
use Carbon\Carbon;

class ProcessRenewalActionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Run all migrations, then seed demo data
        $this->artisan('migrate');
        $this->seed(\Database\Seeders\DemoSeeder::class);
    }

    public function test_it_creates_invoice_payment_and_updates_subscription_and_inventory(): void
    {
        Queue::fake();
        Event::fake();

        // Arrange: provider owner, subscription that is due now, and inventory present
        $providerOwner = User::where('email', 'provider@example.com')->firstOrFail();
        $this->actingAs($providerOwner);

        $subscription = Subscription::firstOrFail();
        $subscription->update([
            'next_renewal_at' => Carbon::now()->subMinute(),
            'completed_at'    => null,
        ]);

        $inventory = Inventory::where('provider_id', $subscription->provider_id)
            ->where('product_id', $subscription->product_id)->firstOrFail();
        $startingOnHand = (int) $inventory->on_hand;

        $dto = new RenewSubscriptionDto(subscriptionId: $subscription->id);

        // Act
        $invoice = app(ProcessRenewal::class)($dto);

        // Assert: invoice exists & paid
        $this->assertInstanceOf(Invoice::class, $invoice);
        $invoice->refresh();
        $this->assertSame(0, (int)$invoice->balance_cents);
        $this->assertGreaterThan(0, (int)$invoice->amount_paid_cents);

        // Payment created
        $this->assertTrue(Payment::where('invoice_id', $invoice->id)->exists());

        // Inventory decreased by qty
        $inventory->refresh();
        $this->assertSame($startingOnHand - (int)$subscription->qty, (int)$inventory->on_hand);

        // Subscription advanced using scheduler
        $subscription->refresh();
        $this->assertNotNull($subscription->last_renewed_at);
        $this->assertTrue($subscription->next_renewal_at === null || $subscription->next_renewal_at->gt(Carbon::now()));

        // Events/Jobs queued
        Event::assertDispatched(InvoicePaid::class);
        Queue::assertPushed(\App\Jobs\SendRenewalEmail::class);
    }
}
