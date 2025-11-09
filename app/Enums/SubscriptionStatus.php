<?php
namespace App\Enums;

enum SubscriptionStatus: string
{
    case Scheduled = 'scheduled';
    case Active    = 'active';
    case Paused    = 'paused';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
    case Expired   = 'expired';
}
