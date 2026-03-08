<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductReviewFactory extends Factory
{
    protected $model = ProductReview::class;

    public function definition(): array
    {
        return [
            'id'          => (string) Str::uuid(),
            'product_id'  => Product::factory(),
            'order_id'    => Order::factory()->completed(),
            'reviewer_id' => User::factory()->buyer(),
            'seller_id'   => User::factory()->seller(),
            'rating'      => fake()->numberBetween(1, 5),
            'review_text' => fake()->optional(0.8)->paragraph(),
        ];
    }

    public function positive(): static
    {
        return $this->state(['rating' => fake()->numberBetween(4, 5)]);
    }

    public function negative(): static
    {
        return $this->state(['rating' => fake()->numberBetween(1, 2)]);
    }
}
