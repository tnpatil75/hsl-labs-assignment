<?php
namespace App\Enums;

enum GenderType: string
{
    case Male    = 'male';
    case Female  = 'female';
    case Other   = 'other';
    case Unknown = 'unknown';
}
