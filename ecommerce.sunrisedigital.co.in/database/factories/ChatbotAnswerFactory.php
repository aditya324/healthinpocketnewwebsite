<?php

namespace Database\Factories;

use App\Models\ChatbotAnswer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatbotAnswer>
 */
class ChatbotAnswerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'question' => fake()->sentence(6).'?',
            'answer' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
