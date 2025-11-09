<?php

namespace App\Actions\Billing;

use App\Events\InvoicePaid;
use App\Jobs\SendRenewalEmail;
use App\Support\DTOs\RenewSubscriptionDto;
use App\Models\{Subscription, Invoice, Inventory, Payment, InventoryMovement};
use App\Enums\{SubscriptionStatus, InvoiceStatus};
use App\Support\Billing\SubscriptionScheduler;
use Illuminate\Support\Str;
use Illuminate\Database\DatabaseManager as DBM;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessRenewal
{
    public function __construct(private DBM $db) {}

    public function __invoke(RenewSubscriptionDto $dto): Invoice
    {
        $subscription = Subscription::with(['patient:id,primary_provider_id','product:id'])
            ->when(
                is_string($dto->subscriptionId) && \Illuminate\Support\Str::isUuid($dto->subscriptionId),
                fn ($q) => $q->where('uuid', $dto->subscriptionId),
                fn ($q) => $q->whereKey($dto->subscriptionId)
            )
            ->firstOrFail();

        $user = auth()->user();
        if (! $user || ! $user->can('renew', $subscription)) {
            abort(403, 'You are not allowed to renew this subscription.');
        }

        $isActive = $subscription->status instanceof \UnitEnum
            ? $subscription->status === SubscriptionStatus::Active
            : $subscription->status === 'active';

        if (! $isActive) {
            abort(422, 'Subscription is not active.');
        }

        $qty = (int) ($subscription->qty ?? 0);
        if ($qty <= 0) {
            abort(422, 'Subscription quantity must be greater than zero.');
        }

        $unit   = (int) ($subscription->unit_price_cents ?? 0);
        $amount = $qty * $unit;

        if ($subscription->discount_type === 'fixed' && (int) $subscription->discount_value_cents > 0) {
            $amount = max(0, $amount - (int) $subscription->discount_value_cents);
        } elseif ($subscription->discount_type === 'percentage' && (int) $subscription->discount_value_bps > 0) {
            $amount = max(0, $amount - intdiv($amount * (int) $subscription->discount_value_bps, 10000));
        }

        $billingStart = now()->toDateString();

        try {
            return $this->db->transaction(function () use ($subscription, $qty, $amount, $billingStart, $user) {

                $providerId = $subscription->provider_id ?: optional($subscription->patient)->primary_provider_id;
                if (! $providerId) {
                    abort(422, 'Provider not found for this subscription/patient.');
                }

                // 1) Invoice (explicit uuid)
                $invoice = Invoice::create([
                    'uuid'                => (string) Str::uuid(),
                    'subscription_id'      => $subscription->id,
                    'provider_id'          => $providerId,
                    'patient_id'           => $subscription->patient_id,
                    'status'               => InvoiceStatus::Issued,
                    'currency'             => 'USD',
                    'amount_due_cents'     => $amount,
                    'amount_paid_cents'    => 0,
                    'balance_cents'        => $amount,
                    'billing_period_start' => $billingStart,
                ]);

                // 2) Inventory lock & decrement
                $inventory = Inventory::where('provider_id', $providerId)
                    ->where('product_id',  $subscription->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $inventory) {
                    abort(422, 'Inventory row not found for provider and product.');
                }
                if ($inventory->on_hand < $qty) {
                    abort(422, 'Insufficient stock.');
                }

                $inventory->decrement('on_hand', $qty);

                // 3) Movement (explicit uuid)
                InventoryMovement::create([
                    'uuid'           => (string) Str::uuid(),
                    'inventory_id'   => $inventory->id,
                    'product_id'     => $subscription->product_id,
                    'location_id'    => $inventory->location_id ?? null,
                    'quantity_delta' => -$qty,
                    'reason'         => 'renewal',
                    'actor_user_id'  => $user->id,
                    'source_type'    => 'invoices',
                    'source_id'      => $invoice->id,
                    'occurred_at'    => now(),
                    'reference'      => ['subscription_id' => $subscription->id],
                ]);

                // 4) Payment (explicit uuid)
                Payment::create([
                    'uuid'         => (string) Str::uuid(),
                    'invoice_id'   => $invoice->id,
                    'provider_id'  => $providerId,
                    'patient_id'   => $subscription->patient_id,
                    'amount_cents' => $amount,
                    'status'       => 'succeeded',
                    'method'       => 'card',
                    'currency'     => $invoice->currency,
                    'processed_at' => now(),
                    'meta'         => ['mock_txn' => 'mock-'.uniqid()],
                ]);

                // 5) Mark invoice paid
                $invoice->update([
                    'status'            => InvoiceStatus::Paid,
                    'amount_paid_cents' => $amount,
                    'balance_cents'     => 0,
                ]);

                // 6) Notify
                event(new InvoicePaid($invoice));
                dispatch(new SendRenewalEmail($invoice));

                // 7) Next renewal via scheduler
                $next = \App\Support\Billing\SubscriptionScheduler::computeNext($subscription->fresh(), now());
                $subscription->forceFill([
                    'last_renewed_at' => now(),
                    'next_renewal_at' => $next,
                    'completed_at'    => $next ? null : now(),
                ])->save();

                return $invoice;
            }, 3);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23505') {
                return Invoice::where('subscription_id', $subscription->id)
                    ->where('billing_period_start', $billingStart)
                    ->firstOrFail();
            }
            throw $e;
        } catch (Throwable $t) {
            Log::error('ProcessRenewal failed', ['error' => $t->getMessage()]);
            throw $t;
        }
    }
}
