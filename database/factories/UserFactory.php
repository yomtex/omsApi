<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'id'                => (string) Str::uuid(),
            'email'             => fake()->unique()->safeEmail(),
            'password'          => Hash::make('password'),
            'full_name'         => fake()->name(),
            'user_type'         => fake()->randomElement(['buyer', 'seller']),
            'email_verified_at' => now(),
            'remember_token'    => Str::random(10),
        ];
    }

    public function buyer(): static
    {
        return $this->state(['user_type' => 'buyer']);
    }

    public function seller(): static
    {
        return $this->state(['user_type' => 'seller']);
    }

    public function admin(): static
    {
        return $this->state(['user_type' => 'seller'])
            ->afterCreating(function (User $user) {
                $user->roles()->create(['role' => 'admin']);
            });
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }
}
