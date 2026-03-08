<?php

namespace Database\Factories;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class WalletTransactionFactory extends Factory
{
    protected $model = WalletTransaction::class;

    public function definition(): array
    {
        $amount  = fake()->randomFloat(2, 100, 50000);
        $before  = fake()->randomFloat(2, 0, 200000);

        return [
            'id'             => (string) Str::uuid(),
            'wallet_id'      => Wallet::factory(),
            'user_id'        => User::factory(),
            'type'           => fake()->randomElement(['credit', 'debit', 'refund']),
            'amount'         => $amount,
            'balance_before' => $before,
            'balance_after'  => $before + $amount,
            'description'    => fake()->sentence(),
            'reference'      => strtoupper(Str::random(16)),
            'status'         => 'completed',
            'metadata'       => [],
        ];
    }

    public function credit(): static
    {
        return $this->state(fn (array $attrs) => [
            'type'          => 'credit',
            'balance_after' => $attrs['balance_before'] + $attrs['amount'],
        ]);
    }

    public function debit(): static
    {
        return $this->state(fn (array $attrs) => [
            'type'          => 'debit',
            'balance_after' => max(0, $attrs['balance_before'] - $attrs['amount']),
        ]);
    }
}
