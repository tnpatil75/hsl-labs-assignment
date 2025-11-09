<?php

namespace App\Contracts\Repositories;

use Illuminate\Support\Collection;

interface PaymentRepository
{
    public function latestForProvider(?int $providerId, int $limit = 10): Collection;
}
