<?php

namespace Database\Factories;

use App\Enums\Trip\FitKind;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\Sequence;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TripFitPoint>
 */
class TripFitPointFactory extends Factory
{
    private const TEXTS = [
        FitKind::Fits->value => [
            'Je reist graag in je eigen tempo',
            'Je vindt de reis zelf al een deel van de vakantie',
            'Je wilt een stad leren kennen, niet afvinken',
            'Je loopt graag een paar uur per dag',
            'Je houdt van een terras met uitzicht op het plein',
        ],
        FitKind::DoesNotFit->value => [
            'Je wilt zo snel mogelijk ter plaatse zijn',
            'Je zoekt elke avond uitgaansleven',
            'Je wilt alles vooraf in groepsverband geregeld',
            'Je reist liever niet met een overstap',
        ],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $kind = fake()->randomElement(FitKind::cases());

        return [
            'trip_id' => Trip::factory(),
            'kind' => $kind,
            'text' => fake()->randomElement(self::TEXTS[$kind->value]),
            'order' => 0,
        ];
    }

    public function fits(): static
    {
        return $this->ofKind(FitKind::Fits);
    }

    public function doesNotFit(): static
    {
        return $this->ofKind(FitKind::DoesNotFit);
    }

    /**
     * Number the points 1, 2, 3, ... in the order they are made.
     */
    public function withIncrementingOrder(): static
    {
        return $this->sequence(
            fn (Sequence $sequence) => ['order' => $sequence->index + 1]
        );
    }

    private function ofKind(FitKind $kind): static
    {
        return $this->state(fn () => [
            'kind' => $kind,
            'text' => fake()->randomElement(self::TEXTS[$kind->value]),
        ]);
    }
}
