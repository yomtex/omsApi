<?php

namespace Database\Factories;

use App\Models\SellerReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SellerReviewFactory extends Factory
{
    protected $model = SellerReview::class;

    public function definition(): array
    {
        return [
            'id'          => (string) Str::uuid(),
            'seller_id'   => User::factory()->seller(),
            'reviewer_id' => User::factory()->buyer(),
            'rating'      => fake()->numberBetween(1, 5),
            'review_text' => fake()->optional(0.7)->paragraph(),
        ];
    }
}
