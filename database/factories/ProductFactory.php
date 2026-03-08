<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    private static array $categories = [
        'electronics', 'vehicles', 'fashion', 'home-garden',
        'real-estate', 'jobs', 'services', 'agriculture',
        'sports-leisure', 'kids-baby',
    ];

    public function definition(): array
    {
        $category = fake()->randomElement(self::$categories);

        return [
            'id'              => (string) Str::uuid(),
            'seller_id'       => User::factory()->seller(),
            'title'           => fake()->sentence(4),
            'description'     => fake()->paragraphs(3, true),
            'category'        => $category,
            'subcategory'     => fake()->word(),
            'price'           => fake()->randomFloat(2, 500, 5000000),
            'condition'       => fake()->randomElement(['new', 'used']),
            'location'        => fake()->randomElement(['Lagos', 'Abuja', 'Port Harcourt', 'Kano', 'Ibadan']),
            'images'          => [fake()->imageUrl(640, 480, 'technics'), fake()->imageUrl(640, 480, 'technics')],
            'features'        => fake()->words(5),
            'status'          => 'active',
            'approval_status' => 'approved',
            'views'           => fake()->numberBetween(0, 5000),
            'approved_by'     => null,
            'approved_at'     => now(),
            'rejection_reason'=> null,
        ];
    }

    public function pending(): static
    {
        return $this->state(['approval_status' => 'pending', 'approved_at' => null]);
    }

    public function rejected(): static
    {
        return $this->state([
            'approval_status'  => 'rejected',
            'rejection_reason' => 'Does not meet listing guidelines.',
            'approved_at'      => null,
        ]);
    }

    public function sold(): static
    {
        return $this->state(['status' => 'sold']);
    }
}
