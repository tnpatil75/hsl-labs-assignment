<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\Patient;
use App\Models\Provider;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Enums\SubscriptionStatus;

class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    public function definition(): array
    {
        $faker = $this->faker;

        $status = SubscriptionStatus::cases()[0] ?? null; // or use SubscriptionStatus::Active if available

        return [
            'uuid'                  => (string) Str::uuid(),
            'patient_id'            => Patient::factory(),
            'product_id'            => Product::factory(),
            'provider_id'           => Provider::factory(),
            'surgery_date'          => $faker->optional()->dateTimeBetween('-1 years', '+6 months'),
            'preop_offset_days'     => $faker->numberBetween(0, 14),
            'duration_months'       => $faker->randomElement([3, 6, 12]),
            'cadence_months'        => $faker->randomElement([1, 3, 6]),
            'qty'                   => $faker->numberBetween(1, 5),
            'unit_price_cents'      => $faker->numberBetween(5000, 20000), // $50–$200
            'status'                => $status,
            'auto_renew'            => $faker->boolean(80), // 80% true
            'notifications_enabled' => $faker->boolean(90),
            'discount_type'         => $faker->optional()->randomElement(['flat', 'percent']),
            'discount_value_cents'  => $faker->optional()->numberBetween(0, 1000),
            'discount_value_bps'    => $faker->optional()->numberBetween(0, 500), // 5%
            'next_renewal_at'       => $faker->dateTimeBetween('+10 days', '+60 days'),
            'last_renewed_at'       => $faker->optional()->dateTimeBetween('-3 months', 'now'),
            'completed_at'          => null,
            'meta' => [
                'notes' => $faker->sentence(),
                'plan_label' => $faker->word(),
            ],
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => SubscriptionStatus::Active]);
    }

    public function dueNow(): static
    {
        return $this->state(fn () => [
            'next_renewal_at' => now()->subDay(),
            'status' => SubscriptionStatus::Active,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => SubscriptionStatus::Completed,
            'completed_at' => now(),
        ]);
    }
}
