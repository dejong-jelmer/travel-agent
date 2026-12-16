<?php

namespace Database\Factories;

use App\Enums\ImageRelation;
use App\Enums\Transport;
use App\Enums\Trip\ItemType;
use App\Enums\Trip\PracticalInfo;
use App\Enums\Trip\PriceLabel;
use App\Enums\Trip\TripType;
use App\Models\Destination;
use App\Models\Faq;
use App\Models\Image;
use App\Models\Itinerary;
use App\Models\Trip;
use App\Models\TripFitPoint;
use App\Models\TripItem;
use App\Models\TripPrice;
use App\Services\CountryService;
use App\Services\SlugService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Trip>
 */
class TripFactory extends Factory
{
    private const HIGHLIGHTS = [
        ['title' => 'Romantische treinrit door de Alpen', 'description' => 'Met adembenemende uitzichten over de bergpassen'],
        ['title' => 'Historische kastelen', 'description' => 'Bezoek unieke UNESCO werelderfgoed locaties'],
        ['title' => 'Lokale culinaire ervaringen', 'description' => 'Inclusief wijnproeverijen bij kleine producenten'],
        ['title' => 'Met de trein door Europa', 'description' => null],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // unique() keeps names distinct within a test, SlugService keeps slugs unique the same
        // way the app does: the nl_NL list has names that share a slug ("Kapel Avezaath", "Kapel-Avezaath").
        $city = fake()->unique()->city();
        $name = $city;
        $slug = SlugService::generateUniqueFor(Trip::class, $name);
        $duration = fake()->numberBetween(6, 14);

        return [
            'name' => $name,
            'slug' => $slug,
            'subtitle' => fake()->text(100),
            'description' => $this->generateDescription($city),
            'featured' => true,
            'type' => TripType::CityTrip,
            'published_at' => today()->toDateTimeString(),
            'highlights' => fake()->optional()->randomElements(self::HIGHLIGHTS, fake()->numberBetween(1, 4)) ?? [],
            'meta_title' => $this->generateMetaTitle($city, $duration),
            'meta_description' => fake()->text(160),
            'min_advance_days' => fake()->numberBetween(21, 42),
            'blocked_dates' => null,
        ];
    }

    private function generateDescription(string $city, ?string $destination = null): string
    {
        $intro = $destination
            ? "Ontdek het prachtige {$city} in {$destination}. "
            : "Ontdek het prachtige {$city}. ";

        $secondLine = 'Deze bijzondere reis brengt u naar de mooiste plekken en verborgen pareltjes.';

        return $intro.$secondLine.fake()->paragraph();
    }

    private function generateMetaTitle(string $city, int $duration, ?string $destination = null): string
    {
        $title = $destination
            ? "Reis naar {$city}, {$destination} | {$duration} dagen"
            : "Reis naar {$city} | {$duration} dagen";

        return Str::substr($title, 0, 60);
    }

    public function withHeroImage(): static
    {
        return $this->has(
            Image::factory()->primary(),
            ImageRelation::HeroImage->value
        );
    }

    public function withImages(int $count = 3): static
    {
        return $this->has(
            Image::factory()->count($count),
            ImageRelation::Images->value
        );
    }

    public function withAnItinerary(): static
    {
        return $this->afterCreating(function (Trip $trip) {
            Itinerary::factory()
                ->withImage()
                ->withRemarks()
                ->count(fake()->numberBetween(6, 14))
                ->withIncrementingDays()
                ->withIncrementingOrder()
                ->create(['trip_id' => $trip->id]);

            $trip->recalculateDuration();
        });
    }

    /**
     * Add mode of transport to Trip
     */
    public function withTransport(): static
    {
        return $this->state(fn (array $attributes) => [
            'transport' => fake()->randomElements([Transport::Train, Transport::Ferry], fake()->numberBetween(1, 2)),
        ]);
    }

    /**
     * Attach random destination from existing pool
     * Requires destinations to be seeded first (via DestinationSeeder)
     */
    public function withDestination(): static
    {
        return $this->afterCreating(function (Trip $trip) {
            if ($destination = Destination::inRandomOrder()->first()) {
                $trip->destinations()->attach($destination);

                // Get locale from CountryService using country_code and region
                $locale = CountryService::getLocaleByCountryCode(
                    $destination->country_code,
                );
                $city = fake($locale)->city();
                $name = "{$city}";
                $slug = SlugService::generateUniqueFor(Trip::class, $name, $trip->id);
                $duration = fake()->numberBetween(6, 14);

                $trip->update([
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $this->generateDescription($city, $destination->name),
                    'meta_title' => $this->generateMetaTitle($city, $duration, $destination->name),
                ]);
            }
        });
    }

    public function withItems(): static
    {
        return $this->afterCreating(function (Trip $trip) {
            foreach ([ItemType::Inclusion, ItemType::Exclusion] as $type) {
                TripItem::create([
                    'trip_id' => $trip->id,
                    'type' => $type,
                    'item' => fake()->sentence(),
                ]);
            }
        });
    }

    /**
     * Update trip with 'practical infromation' section headers
     * defined in App\Enums\Trip\PracticalInfo
     */
    public function withPracticalInfo(): static
    {
        return $this->afterCreating(function (Trip $trip) {
            $trip->update([
                'practical_info' => collect(PracticalInfo::cases())
                    ->mapWithKeys(fn (PracticalInfo $case) => [
                        $case->value => $case->isShortText()
                            ? fake()->sentence(4)
                            : '<p>'.fake()->text(fake()->numberBetween(50, 250)).'</p>',
                    ])
                    ->all(),
            ]);
        });
    }

    /**
     * Update trip with 'blocked_dates'
     */
    public function withBlockedDates(): static
    {
        return $this->afterCreating(function (Trip $trip) {
            $trip->update([
                'blocked_dates' => [
                    'dates' => [
                        now()->addDays(fake()->numberBetween(1, 10))->format('Y-m-d'),
                        now()->addDays(fake()->numberBetween(10, 30))->format('Y-m-d'),
                        ['start' => now()->addDays(fake()->numberBetween(40, 80))->format('Y-m-d'), 'end' => now()->addDays(fake()->numberBetween(81, 105))->format('Y-m-d')],
                    ],
                    'weekdays' => fake()->randomElements(range(0, 6)),
                ],
            ]);
        });
    }

    public function withFaqs(int $count = 3): static
    {
        return $this->has(
            Faq::factory()->count($count)->withIncrementingOrder()
        );
    }

    /**
     * A shown "past deze reis bij je" block, with points that fit the traveller and points that fit less well.
     */
    public function withFitPoints(int $fits = 4, int $doesNotFit = 2): static
    {
        return $this->state(['show_fit_points' => true])
            ->has(TripFitPoint::factory()->count($fits)->fits()->withIncrementingOrder(), 'fitPoints')
            ->has(TripFitPoint::factory()->count($doesNotFit)->doesNotFit()->withIncrementingOrder(), 'fitPoints');
    }

    public function withPrices(): static
    {
        return $this->afterCreating(function (Trip $trip) {
            $seasons = [PriceLabel::LowSeason, PriceLabel::MidSeason, PriceLabel::HighSeason];

            foreach ($seasons as $index => $season) {
                $validFrom = now()->addMonths($index * 4);
                $validUntil = $validFrom->copy()->addMonths(4)->subDay();

                TripPrice::factory()->create([
                    'trip_id' => $trip->id,
                    'valid_from' => $validFrom->format('Y-m-d'),
                    'valid_until' => $validUntil->format('Y-m-d'),
                    'label' => $season,
                ]);
            }
        });
    }
}
