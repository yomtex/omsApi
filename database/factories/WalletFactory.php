<?php

namespace Database\Factories;

use App\Models\Wallet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class WalletFactory extends Factory
{
    protected $model = Wallet::class;

    public function definition(): array
    {
        return [
            'id'        => (string) Str::uuid(),
            'user_id'   => User::factory(),
            'balance'   => fake()->randomFloat(2, 0, 500000),
            'currency'  => 'NGN',
            'is_frozen' => false,
        ];
    }

    public function frozen(): static
    {
        return $this->state(['is_frozen' => true]);
    }

    public function empty(): static
    {
        return $this->state(['balance' => 0.00]);
    }
}
