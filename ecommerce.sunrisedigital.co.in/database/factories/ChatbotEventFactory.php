<?php

namespace Database\Factories;

use App\Models\ChatbotEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatbotEvent>
 */
class ChatbotEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'answered',
            'question' => fake()->sentence(5).'?',
            'page_type' => null,
        ];
    }

    public function type(string $type): static
    {
        return $this->state(fn (): array => ['type' => $type]);
    }
}
