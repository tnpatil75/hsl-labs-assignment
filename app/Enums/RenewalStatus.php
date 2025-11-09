<?php
namespace App\Enums;

enum RenewalStatus: string
{
    case Scheduled   = 'scheduled';
    case InProgress  = 'in_progress';
    case Succeeded   = 'succeeded';
    case Skipped     = 'skipped';
    case Failed      = 'failed';
    case Cancelled   = 'cancelled';
}
