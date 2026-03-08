<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'id'            => (string) Str::uuid(),
            'name'          => ucfirst($name),
            'slug'          => Str::slug($name),
            'icon'          => fake()->randomElement(['package', 'smartphone', 'car', 'home', 'shirt', 'building']),
            'description'   => fake()->sentence(),
            'subcategories' => fake()->words(4),
            'sort_order'    => fake()->numberBetween(1, 100),
            'is_active'     => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
