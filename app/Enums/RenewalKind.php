<?php
namespace App\Enums;

enum RenewalKind: string
{
    case Auto   = 'auto';
    case Manual = 'manual';
    case Retry  = 'retry';
}
