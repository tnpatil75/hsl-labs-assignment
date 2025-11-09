<?php

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\ProviderRepository;
use App\Models\Provider;
use Illuminate\Contracts\Auth\Authenticatable;

class EloquentProviderRepository implements ProviderRepository
{
    public function resolveForUser(?Authenticatable $user): ?Provider
    {
        if (! $user) {
            return Provider::first();
        }

        if (method_exists($user, 'relationLoaded') && $user->relationLoaded('provider') && $user->provider) {
            return $user->provider;
        }

        if (property_exists($user, 'provider_id') && $user->provider_id) {
            return Provider::find($user->provider_id) ?? Provider::first();
        }

        return Provider::first();
    }
}
