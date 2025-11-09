<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Invoice;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InvoicePaid
{
    use Dispatchable, SerializesModels;

    /**
     * The paid invoice instance.
     */
    public function __construct(public Invoice $invoice)
    {
        // No heavy work here; listeners can do the rest.
    }
}
