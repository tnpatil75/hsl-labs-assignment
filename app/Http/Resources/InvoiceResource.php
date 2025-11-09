<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'                   => (string) $this->id,
            'subscription_id'      => (string) $this->subscription_id,
            'status'               => $this->status,
            'amount_cents'         => (int) $this->amount_cents,
            'currency'             => $this->currency,
            'shipping_cents'       => (int) ($this->shipping_cents ?? 0),
            'tax_cents'            => (int) ($this->tax_cents ?? 0),
            'billing_period_start' => $this->billing_period_start,
            'billing_period_end'   => $this->billing_period_end,
            'created_at'           => optional($this->created_at)?->toIso8601String(),
        ];
    }
}
