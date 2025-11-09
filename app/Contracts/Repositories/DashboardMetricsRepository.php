<?php

namespace App\Contracts\Repositories;

use DateTimeInterface;

interface DashboardMetricsRepository
{
    public function countPatientsForProvider(?int $providerId): int;

    public function countProductsForProvider(?int $providerId): int;

    public function sumOnHandForProvider(?int $providerId): int;

    public function countPendingRenewalsForProvider(?int $providerId, ?DateTimeInterface $asOf = null): int;
}
