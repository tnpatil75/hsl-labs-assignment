<?php

namespace Database\Factories;

use App\Models\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Enums\ProviderType;
use App\Enums\RecordStatus;

class ProviderFactory extends Factory
{
    protected $model = Provider::class;

    public function definition(): array
    {
        // Safely pick enum cases (works even if you add cases later)
        $type   = ProviderType::cases()[0] ?? null;      // e.g., ProviderType::LAB
        $status = RecordStatus::cases()[0] ?? null;      // e.g., RecordStatus::ACTIVE

        return [
            'uuid'          => (string) Str::uuid(),
            'name'          => $this->faker->company(),
            'code'          => strtoupper(Str::random(6)),
            'type'          => $type,            // can accept enum case or its value because of enum cast
            'status'        => $status,          // same
            'owner_user_id' => null,             // set in seeder when linking to a user
            'meta'          => [
                'address' => $this->faker->address(),
                'support' => $this->faker->companyEmail(),
            ],
        ];
    }

    public function withOwner(int $userId): static
    {
        return $this->state(fn() => ['owner_user_id' => $userId]);
    }

    public function status(RecordStatus $status): static
    {
        return $this->state(fn() => ['status' => $status]);
    }

    public function type(ProviderType $type): static
    {
        return $this->state(fn() => ['type' => $type]);
    }
}
