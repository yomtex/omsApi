<?php

namespace Database\Factories;

use App\Models\SearchHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SearchHistoryFactory extends Factory
{
    protected $model = SearchHistory::class;

    public function definition(): array
    {
        return [
            'id'      => (string) Str::uuid(),
            'user_id' => User::factory(),
            'query'   => fake()->words(fake()->numberBetween(1, 4), true),
            'filters' => fake()->optional(0.4)->passthrough([
                'category'  => fake()->word(),
                'condition' => fake()->randomElement(['new', 'used']),
                'min_price' => fake()->numberBetween(100, 1000),
            ]),
        ];
    }
}
