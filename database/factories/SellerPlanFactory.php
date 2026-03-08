<?php

namespace Database\Factories;

use App\Models\SellerPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SellerPlanFactory extends Factory
{
    protected $model = SellerPlan::class;

    public function definition(): array
    {
        return [
            'id'               => (string) Str::uuid(),
            'user_id'          => User::factory(),
            'plan_type'        => 'basic',
            'max_listings'     => 5,
            'listings_used'    => 0,
            'can_upload_docs'  => false,
            'featured_listings'=> 0,
            'is_active'        => true,
            'activated_by'     => null,
            'activated_at'     => null,
            'expires_at'       => null,
        ];
    }

    public function standard(): static
    {
        return $this->state([
            'plan_type'        => 'standard',
            'max_listings'     => 20,
            'can_upload_docs'  => true,
            'featured_listings'=> 3,
            'activated_at'     => now(),
            'expires_at'       => now()->addMonths(1),
        ]);
    }

    public function premium(): static
    {
        return $this->state([
            'plan_type'        => 'premium',
            'max_listings'     => 50,
            'can_upload_docs'  => true,
            'featured_listings'=> 10,
            'activated_at'     => now(),
            'expires_at'       => now()->addMonths(1),
        ]);
    }

    public function enterprise(): static
    {
        return $this->state([
            'plan_type'        => 'enterprise',
            'max_listings'     => 9999,
            'can_upload_docs'  => true,
            'featured_listings'=> 50,
            'activated_at'     => now(),
            'expires_at'       => null,
        ]);
    }
}
