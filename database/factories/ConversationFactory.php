<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    public function definition(): array
    {
        return [
            'id'              => (string) Str::uuid(),
            'buyer_id'        => User::factory()->buyer(),
            'seller_id'       => User::factory()->seller(),
            'product_id'      => Product::factory(),
            'last_message_at' => fake()->dateTimeThisMonth(),
        ];
    }
}
