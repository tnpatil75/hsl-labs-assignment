<?php
namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft     = 'draft';
    case Issued    = 'issued';
    case Paid      = 'paid';
    case Void      = 'void';
    case Cancelled = 'cancelled';
    case Overdue   = 'overdue';
}
