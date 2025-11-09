<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Billing\ProcessRenewal;
use App\Http\Controllers\Controller;
use App\Http\Requests\RenewSubscriptionRequest;
use App\Enums\InvoiceStatus;
use App\Models\Subscription;
use App\Support\DTOs\RenewSubscriptionDto;
use Illuminate\Http\JsonResponse;

class RenewalsController extends Controller
{
    public function store(RenewSubscriptionRequest $request, ProcessRenewal $action): JsonResponse
    {
        // Test sends a UUID in subscription_id -> resolve to internal numeric id
        $subscriptionUuid = (string) $request->validated('subscription_id');

        $subscription = Subscription::query()
            ->where('uuid', $subscriptionUuid)
            ->firstOrFail();

        // DTO expects the internal numeric id        
        $dto = new \App\Support\DTOs\RenewSubscriptionDto(
            subscriptionId: $request->validated('subscription_id'),
        );

        $invoice = $action($dto);

        $status = $invoice->status instanceof \UnitEnum
            ? $invoice->status->value
            : (string) $invoice->status;

        // Test expects 200 OK and a { data: ... } payload with status
        return response()->json([
            'data' => [
                'id'                   => (string) $invoice->uuid,
                'subscription_id'      => $invoice->subscription_id,
                'status'               => $status,
                'currency'             => $invoice->currency,
                'amount_due_cents'     => $invoice->amount_due_cents,
                'amount_paid_cents'    => $invoice->amount_paid_cents,
                'balance_cents'        => $invoice->balance_cents,
                'billing_period_start' => optional($invoice->billing_period_start)->toDateString(),
                'billing_period_end'   => optional($invoice->billing_period_end)->toDateString(),
                'created_at'           => $invoice->created_at,
                'updated_at'           => $invoice->updated_at,
            ],
        ], 200);
    }
}
