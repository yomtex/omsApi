<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition(): array
    {
        return [
            'id'              => (string) Str::uuid(),
            'conversation_id' => Conversation::factory(),
            'sender_id'       => User::factory(),
            'content'         => fake()->sentence(fake()->numberBetween(3, 20)),
            'read_at'         => fake()->optional(0.6)->dateTimeThisMonth(),
        ];
    }

    public function unread(): static
    {
        return $this->state(['read_at' => null]);
    }
}
