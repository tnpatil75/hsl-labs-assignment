<?php

namespace Database\Factories;

use App\Models\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserRoleFactory extends Factory
{
    protected $model = UserRole::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->randomElement([
            'Distributor', 'Staff Manager', 'Phlebotomist', 'Reception', 'Operations'
        ]);

        return [
            'name' => $name,
            'slug' => Str::slug($name), // e.g. staff-manager
            'meta' => [
                'scope' => 'staff', // this model is used by StaffAssignment.role_id
            ],
        ];
    }

    public function slug(string $slug, ?string $name = null): static
    {
        return $this->state(fn () => [
            'slug' => $slug,
            'name' => $name ?? Str::headline($slug),
        ]);
    }
}
