<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        $data = [
            'name'              => $this->faker->name(),
            'email'             => $this->faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            // Let the "hashed" cast hash this:
            'password'          => 'password',
            'remember_token'    => Str::random(10),
        ];

        // Optional columns (auto-detected)
        if (Schema::hasColumn('users', 'role'))         $data['role'] = 'provider';
        if (Schema::hasColumn('users', 'provider_id'))  $data['provider_id'] = null;
        if (Schema::hasColumn('users', 'uuid'))         $data['uuid'] = (string) Str::uuid();
        if (Schema::hasColumn('users', 'status'))       $data['status'] = 'active';
        if (Schema::hasColumn('users', 'phone'))        $data['phone'] = $this->faker->e164PhoneNumber();
        if (Schema::hasColumn('users', 'record_status'))$data['record_status'] = 'active';

        return $data;
    }

    public function provider(): static { return $this->state(fn()=>['role'=>'provider']); }
    public function staff(): static    { return $this->state(fn()=>['role'=>'staff']); }
    public function patient(): static  { return $this->state(fn()=>['role'=>'patient']); }
    public function admin(): static    { return $this->state(fn()=>['role'=>'admin']); }
}
