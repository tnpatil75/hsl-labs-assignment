<?php
namespace App\Enums;

enum PaymentMethod: string
{
    case Card       = 'card';
    case Upi        = 'upi';
    case Netbanking = 'netbanking';
    case Cash       = 'cash';
    case Other      = 'other';
}
