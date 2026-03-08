<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'id'                => (string) Str::uuid(),
            'buyer_id'          => User::factory()->buyer(),
            'seller_id'         => User::factory()->seller(),
            'product_id'        => Product::factory(),
            'amount'            => fake()->randomFloat(2, 1000, 500000),
            'status'            => 'pending',
            'payment_reference' => strtoupper(Str::random(16)),
        ];
    }

    public function completed(): static
    {
        return $this->state(['status' => 'completed']);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => 'cancelled']);
    }

    public function refunded(): static
    {
        return $this->state(['status' => 'refunded']);
    }
}
