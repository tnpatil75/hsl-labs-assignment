<?php

namespace App\Contracts\Repositories;

use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\Provider;

interface ProviderRepository
{
    public function resolveForUser(?Authenticatable $user): ?Provider;
}
