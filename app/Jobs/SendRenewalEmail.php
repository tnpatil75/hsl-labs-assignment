<?php

namespace App\Jobs;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Message;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendRenewalEmail implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Keep this public property — tests assert on it.
     */
    public function __construct(public Invoice $invoice)
    {
        // No-op; SerializesModels will turn this into a model identifier safely.
    }

    public function handle(): void
    {
        // Ensure relations exist when the job runs
        $invoice = $this->invoice->loadMissing('subscription.patient');
        $subscription = $invoice->subscription;
        $patient = $subscription?->patient;

        $to = $patient?->email ?: 'noreply@example.com';

        $amount   = number_format(($invoice->amount_cents ?? 0) / 100, 2);
        $period   = $invoice->billing_period_start ?? now()->toDateString();
        $currency = $invoice->currency ?? 'USD';

        Mail::raw(
            "Your renewal for {$period} has been processed.\nAmount: {$amount} {$currency}",
            function (Message $m) use ($to) {
                $m->to($to)->subject('HSL Labs — Renewal Confirmation');
            }
        );
    }
}
