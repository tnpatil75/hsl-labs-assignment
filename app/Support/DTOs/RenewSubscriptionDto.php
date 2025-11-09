<?php

namespace App\Support\DTOs;

class RenewSubscriptionDto
{
    public function __construct(
        public readonly string|int $subscriptionId,
        public readonly ?string $note = null,
    ) {}
}
