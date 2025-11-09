<?php

namespace Database\Factories;

use App\Models\StaffAssignment;
use App\Models\User;
use App\Models\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class StaffAssignmentFactory extends Factory
{
    protected $model = StaffAssignment::class;

    public function definition(): array
    {
        $provider = Provider::factory()->create();

        return [
            'uuid'        => (string) Str::uuid(),
            'user_id'     => User::factory()->staff(),
            'provider_id' => $provider->id,
            'location_id' => $provider->locations()->inRandomOrder()->value('id'),
            'is_active'   => true,
            'meta'        => [
                'note' => $this->faker->sentence(),
            ],
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
