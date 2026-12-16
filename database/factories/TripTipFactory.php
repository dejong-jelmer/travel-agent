<?php

namespace Database\Factories;

use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\Sequence;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TripTip>
 */
class TripTipFactory extends Factory
{
    private const TIPS = [
        ['Neem een laag bed', 'Ben je lang, kies dan een benedenbed: daar kunnen je benen over de rand.'],
        ['Bagage bij de overstap', 'Op het station staan kluisjes in verschillende maten, te reserveren ter plekke.'],
        ['Ontbijt aan boord', 'Het ontbijt is eenvoudig. Neem gerust iets lekkers mee voor onderweg.'],
        ['Oordopjes', 'Een nachttrein maakt geluid. Met oordopjes slaap je een stuk beter.'],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$title, $text] = fake()->randomElement(self::TIPS);

        return [
            'trip_id' => Trip::factory(),
            'title' => $title,
            'text' => '<p>'.$text.'</p>',
            'order' => 0,
        ];
    }

    /**
     * Number the tips 1, 2, 3, ... in the order they are made.
     */
    public function withIncrementingOrder(): static
    {
        return $this->sequence(
            fn (Sequence $sequence) => ['order' => $sequence->index + 1]
        );
    }
}
