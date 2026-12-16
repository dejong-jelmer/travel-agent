<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SleepingOption>
 */
class SleepingOptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => fake()->randomElement(['Ligrijtuig voor zes', 'Ligrijtuig voor vier', 'Minicabine', 'Slaaprijtuig']),
            'space' => fake()->randomElement(['Gedeelde coupé', 'Eigen cabine']),
            'lockable' => fake()->randomElement(['Ja', 'Nee']),
            'washing' => fake()->randomElement(['Gedeeld, in het rijtuig', 'Wastafel in de coupé']),
            'bed' => fake()->randomElement(['Couchette met deken en kussen', 'Bed van 190 bij 63,5 cm']),
            'breakfast' => fake()->randomElement(['Eenvoudig ontbijt', 'Ontbijt naar keuze']),
            'note' => null,
        ];
    }

    public function withNote(string $note = 'Ben je lang, kies dan een benedenbed.'): static
    {
        return $this->state(fn () => ['note' => $note]);
    }
}
