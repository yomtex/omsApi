<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProfileFactory extends Factory
{
    protected $model = Profile::class;

    public function definition(): array
    {
        return [
            'id'               => (string) Str::uuid(),
            'user_id'          => User::factory(),
            'full_name'        => fake()->name(),
            'avatar_url'       => fake()->imageUrl(200, 200, 'people'),
            'phone'            => fake()->phoneNumber(),
            'location'         => fake()->randomElement(['Lagos', 'Abuja', 'Port Harcourt', 'Kano', 'Ibadan', 'Benin City']),
            'is_seller'        => false,
            'user_type'        => 'buyer',
            'is_suspended'     => false,
            'is_blocked'       => false,
            'suspended_reason' => null,
            'suspended_at'     => null,
            'blocked_at'       => null,
        ];
    }

    public function seller(): static
    {
        return $this->state(['is_seller' => true, 'user_type' => 'seller']);
    }

    public function suspended(): static
    {
        return $this->state([
            'is_suspended'     => true,
            'suspended_reason' => 'Policy violation',
            'suspended_at'     => now(),
        ]);
    }
}
