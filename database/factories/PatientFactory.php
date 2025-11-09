<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\User;
use App\Models\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Enums\GenderType;
use App\Enums\RecordStatus;

class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        // Sensible defaults for enums (customize if you prefer explicit cases)
        $gender = GenderType::cases()[0] ?? null;        // e.g., GenderType::Other
        $status = RecordStatus::cases()[0] ?? null;      // e.g., RecordStatus::Active

        $faker = $this->faker;

        return [
            'uuid'                => (string) Str::uuid(),
            'user_id'             => User::factory()->patient(),
            'primary_provider_id' => Provider::factory(),
            'gender'              => $gender,
            'dob'                 => $faker->dateTimeBetween('-65 years', '-18 years'),
            'surgery_date'        => $faker->optional(0.6)->dateTimeBetween('-2 years', '+6 months'),
            'phone'               => $faker->e164PhoneNumber(),
            'code'                => strtoupper(Str::random(8)),
            'status'              => $status,
            'meta'                => [
                'notes' => $faker->sentence(),
            ],
            'ship_line1'          => $faker->streetAddress(),
            'ship_line2'          => $faker->optional()->secondaryAddress(),
            'ship_city'           => $faker->city(),
            'ship_state'          => $faker->state(),
            'ship_postal_code'    => $faker->postcode(),
            'ship_country_code'   => $faker->countryCode(),
        ];
    }

    public function male(): static
    {
        return $this->state(fn () => ['gender' => GenderType::Male]);
    }

    public function female(): static
    {
        return $this->state(fn () => ['gender' => GenderType::Female]);
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => RecordStatus::Active]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => RecordStatus::Inactive]);
    }
}
