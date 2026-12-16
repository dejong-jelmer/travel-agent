<?php

namespace Database\Factories;

use App\Enums\Destination\TravelInfo;
use App\Models\Destination;
use App\Services\CountryService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Destination>
 */
class DestinationFactory extends Factory
{
    /**
     * Define the model's default state.
     * Returns a unique European destination from CountryService
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $destination = CountryService::uniqueRandom();

        return [
            'country_code' => $destination['country_code'],
            'region' => $destination['region'],
            'name' => $destination['name'],
        ];
    }

    /**
     * Create a destination with a specific name
     */
    public function withName(string $destinationName): static
    {
        return $this->state(fn () => [
            'name' => $destinationName,
        ]);
    }

    /**
     * A destination with practical facts for the trip page: the given ones, or that many made up
     *
     * @param  int|list<array{label: string, value: string}>  $facts
     */
    public function withPracticalFacts(int|array $facts = 3): static
    {
        return $this->state(fn () => [
            'practical_facts' => is_array($facts) ? $facts : array_map(fn () => [
                'label' => fake()->words(2, true),
                'value' => fake()->sentence(),
            ], range(1, $facts)),
        ]);
    }

    /**
     * Update destination with travel infromation with section headers
     * defined in App\Enums\Destination\TravelInfo
     */
    public function withTravelInfo(): static
    {
        return $this->afterCreating(function (Destination $destination) {
            $destination->update([
                'travel_info' => collect(TravelInfo::cases())
                    ->mapWithKeys(fn ($case) => [
                        $case->value => fake()->text(fake()->numberBetween(50, 250)),
                    ])
                    ->all(),
            ]);
        });
    }
}
