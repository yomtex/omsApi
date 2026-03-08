<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductQna;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductQnaFactory extends Factory
{
    protected $model = ProductQna::class;

    public function definition(): array
    {
        return [
            'id'                    => (string) Str::uuid(),
            'product_id'            => Product::factory(),
            'seller_id'             => User::factory()->seller(),
            'question'              => fake()->sentence() . '?',
            'answer'                => fake()->paragraph(),
            'is_ai_generated'       => false,
            'is_verified_by_seller' => false,
            'is_approved'           => false,
            'approved_by'           => null,
            'sort_order'            => fake()->numberBetween(0, 20),
        ];
    }

    public function approved(): static
    {
        return $this->state([
            'is_approved'           => true,
            'is_verified_by_seller' => true,
        ]);
    }

    public function aiGenerated(): static
    {
        return $this->state(['is_ai_generated' => true]);
    }
}
