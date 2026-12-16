<?php

namespace Database\Factories;

use App\Enums\Trip\TimetableDirection;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\Sequence;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TripTimetableRow>
 */
class TripTimetableRowFactory extends Factory
{
    private const STATIONS = ['Amsterdam Centraal', 'Utrecht Centraal', 'Arnhem Centraal', 'Rotterdam Centraal', 'Den Haag HS'];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'direction' => fake()->randomElement(TimetableDirection::cases()),
            'station' => fake()->randomElement(self::STATIONS),
            'time' => fake()->time('H:i'),
            'order' => 0,
        ];
    }

    public function outbound(): static
    {
        return $this->state(fn () => ['direction' => TimetableDirection::Outbound]);
    }

    public function return(): static
    {
        return $this->state(fn () => ['direction' => TimetableDirection::Return]);
    }

    /**
     * Number the rows 1, 2, 3, ... in the order they are made.
     */
    public function withIncrementingOrder(): static
    {
        return $this->sequence(
            fn (Sequence $sequence) => ['order' => $sequence->index + 1]
        );
    }
}
