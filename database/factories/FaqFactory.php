<?php

namespace Database\Factories;

use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\Sequence;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Faq>
 */
class FaqFactory extends Factory
{
    private const QUESTIONS = [
        'Hoeveel bagage kan ik meenemen in de trein?',
        'Kan ik de reis verlengen met een paar dagen?',
        'Zijn de treinkaartjes flexibel?',
        'Wat gebeurt er als ik een aansluiting mis?',
        'Is deze reis geschikt voor kinderen?',
        'Kan ik een eigen kamer boeken?',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'question' => fake()->randomElement(self::QUESTIONS),
            'answer' => fake()->paragraph(3),
            'order' => 0,
        ];
    }

    public function withIncrementingOrder(): static
    {
        return $this->sequence(
            fn (Sequence $sequence) => ['order' => $sequence->index + 1]
        );
    }
}
