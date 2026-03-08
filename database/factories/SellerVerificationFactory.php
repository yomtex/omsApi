<?php

namespace Database\Factories;

use App\Models\SellerVerification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SellerVerificationFactory extends Factory
{
    protected $model = SellerVerification::class;

    public function definition(): array
    {
        return [
            'id'                 => (string) Str::uuid(),
            'user_id'            => User::factory(),
            'phone_verified'     => false,
            'email_verified'     => false,
            'id_verified'        => false,
            'business_verified'  => false,
            'total_sales'        => 0,
            'trust_score'        => 0,
            'verification_level' => 'basic',
            'badges'             => [],
            'verified_at'        => null,
        ];
    }

    public function verified(): static
    {
        return $this->state([
            'phone_verified'    => true,
            'email_verified'    => true,
            'id_verified'       => true,
            'trust_score'       => fake()->numberBetween(60, 100),
            'verification_level'=> 'verified',
            'badges'            => ['trusted_seller', 'verified_id'],
            'verified_at'       => now(),
        ]);
    }
}
