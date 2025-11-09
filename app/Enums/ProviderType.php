<?php
namespace App\Enums;

enum ProviderType: string
{
    case Organization = 'organization';
    case Individual   = 'individual';
}
