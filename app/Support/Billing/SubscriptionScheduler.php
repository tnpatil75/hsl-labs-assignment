<?php

namespace App\Support\Billing;

use App\Models\Subscription;
use Carbon\Carbon;

class SubscriptionScheduler
{
    public static function computeNext(?Subscription $s, ?Carbon $asOf = null): ?Carbon
    {
        if (! $s || ! $s->surgery_date) return null;

        $asOf     = $asOf ?: now();
        $surgery  = Carbon::parse($s->surgery_date)->startOfDay();
        $cadence  = max(1, (int)($s->cadence_months ?? 1));      // months between renewals after surgery
        $duration = max(1, (int)($s->duration_months ?? 4));     // total months of coverage

        // Before surgery: first “renewal”/dispense is the surgery day
        if ($asOf->lt($surgery)) {
            return $surgery->copy();
        }

        // After surgery: next cycle boundary
        $monthsElapsed = $surgery->diffInMonths($asOf) + 1;      // the next cycle index (1-based)
        $cycles        = (int)ceil($monthsElapsed / $cadence);   // which cadence bucket we’re entering
        $targetMonths  = $cycles * $cadence;

        if ($targetMonths > $duration) {
            return null; // done; no further renewals
        }

        return $surgery->copy()->addMonthsNoOverflow($targetMonths)->startOfDay();
    }

    public static function isComplete(?Subscription $s, ?Carbon $asOf = null): bool
    {
        return self::computeNext($s, $asOf) === null;
    }
}
