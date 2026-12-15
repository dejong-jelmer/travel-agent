<?php

namespace Tests\Feature;

use App\Enums\Trip\FitKind;
use App\Enums\Trip\TripFormat;
use App\Enums\Trip\TripType;
use App\Models\Destination;
use App\Models\Trip;
use App\Models\TripFitPoint;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TripFitPointTest extends TestCase
{
    use RefreshDatabase;

    private Trip $trip;

    private Collection $destinations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CountrySeeder::class);

        Storage::fake(config('images.disk'));
        Storage::makeDirectory(config('images.directory'));

        $this->destinations = Destination::factory(2)->create();
        $this->trip = Trip::factory()->create();
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function baseTripData(array $overrides = []): array
    {
        return array_merge([
            'name' => fake()->words(2, true),
            'subtitle' => fake()->text(150),
            'description' => fake()->paragraph(),
            'heroImage' => UploadedFile::fake()->image('hero.jpg'),
            'images' => [UploadedFile::fake()->image('img.jpg')],
            'destinations' => $this->destinations->modelKeys(),
            'published_at' => now()->toDateTimeString(),
            'type' => TripType::CityTrip->value,
            'format' => TripFormat::Individual->value,
            'meta_title' => fake()->text(60),
            'meta_description' => fake()->text(160),
        ], $overrides);
    }

    /**
     * Rows as the form posts them: one ['text' => ...] per point.
     *
     * @return list<array{text: string}>
     */
    private function rows(string ...$texts): array
    {
        return array_map(fn (string $text) => ['text' => $text], $texts);
    }

    /**
     * The points of a trip as [kind, text, order] in the order of the relation.
     *
     * @return list<array{0: string, 1: string, 2: int}>
     */
    private function storedPoints(Trip $trip): array
    {
        return $trip->fitPoints()->get()
            ->sortBy(fn (TripFitPoint $point) => [$point->kind->value === FitKind::Fits->value ? 0 : 1, $point->order])
            ->map(fn (TripFitPoint $point) => [$point->kind->value, $point->text, $point->order])
            ->values()
            ->all();
    }

    private function update(array $overrides): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('admin.trips.update', $this->trip), $this->baseTripData($overrides));
    }

    // Saving

    public function test_admin_can_create_a_trip_with_points_of_both_kinds_in_the_submitted_order(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.trips.store'), $this->baseTripData([
            'show_fit_points' => '1',
            'fit_closing_line' => 'Twijfel je nog? Vraag het gerust.',
            'fit_points' => [
                'fits' => $this->rows('Je reist graag in je eigen tempo', 'Je loopt graag'),
                'does_not_fit' => $this->rows('Je wilt snel ter plaatse zijn'),
            ],
        ]))->assertSessionHasNoErrors();

        $trip = Trip::latest('id')->first();

        $this->assertTrue($trip->show_fit_points);
        $this->assertSame('Twijfel je nog? Vraag het gerust.', $trip->fit_closing_line);
        $this->assertSame([
            ['fits', 'Je reist graag in je eigen tempo', 1],
            ['fits', 'Je loopt graag', 2],
            ['does_not_fit', 'Je wilt snel ter plaatse zijn', 1],
        ], $this->storedPoints($trip));
    }

    public function test_admin_can_create_a_trip_without_points_with_the_block_off(): void
    {
        $this->actingAsAdmin();

        // FormData leaves out empty lists, so fit_points is missing altogether
        $this->post(route('admin.trips.store'), $this->baseTripData(['show_fit_points' => '0']))
            ->assertSessionHasNoErrors();

        $trip = Trip::latest('id')->first();

        $this->assertFalse($trip->show_fit_points);
        $this->assertSame([], $this->storedPoints($trip));
    }

    public function test_trip_update_saves_the_points_and_trims_their_text(): void
    {
        $this->actingAsAdmin();

        $this->update([
            'show_fit_points' => '1',
            'fit_points' => [
                'fits' => $this->rows('  Je houdt van musea  '),
                'does_not_fit' => $this->rows("Je wilt elke avond uitgaan\t"),
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame([
            ['fits', 'Je houdt van musea', 1],
            ['does_not_fit', 'Je wilt elke avond uitgaan', 1],
        ], $this->storedPoints($this->trip));
    }

    public function test_trip_update_saves_a_new_order_and_leaves_out_removed_points(): void
    {
        $this->actingAsAdmin();
        TripFitPoint::factory()->fits()->create(['trip_id' => $this->trip->id, 'text' => 'Eerste', 'order' => 1]);
        TripFitPoint::factory()->fits()->create(['trip_id' => $this->trip->id, 'text' => 'Tweede', 'order' => 2]);
        TripFitPoint::factory()->fits()->create(['trip_id' => $this->trip->id, 'text' => 'Weg ermee', 'order' => 3]);
        TripFitPoint::factory()->doesNotFit()->create(['trip_id' => $this->trip->id, 'text' => 'Minder', 'order' => 1]);
        $otherTripPoint = TripFitPoint::factory()->create();

        $this->update([
            'fit_points' => [
                'fits' => $this->rows('Tweede', 'Eerste'),
                'does_not_fit' => $this->rows('Minder'),
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame([
            ['fits', 'Tweede', 1],
            ['fits', 'Eerste', 2],
            ['does_not_fit', 'Minder', 1],
        ], $this->storedPoints($this->trip));
        $this->assertModelExists($otherTripPoint);
    }

    public function test_trip_update_without_points_deletes_all_points_of_the_trip(): void
    {
        $this->actingAsAdmin();
        TripFitPoint::factory()->count(2)->create(['trip_id' => $this->trip->id]);

        $this->update(['show_fit_points' => '0'])->assertSessionHasNoErrors();

        $this->assertSame(0, $this->trip->fitPoints()->count());
    }

    public function test_trip_update_clears_the_closing_line_back_to_the_default(): void
    {
        $this->actingAsAdmin();
        $this->trip->update(['fit_closing_line' => 'Een eigen slotzin.']);

        $this->update(['fit_closing_line' => ''])->assertSessionHasNoErrors();

        $this->trip->refresh();
        $this->assertNull($this->trip->fit_closing_line);
        $this->assertSame(Trip::defaultFitClosingLine(), $this->trip->fit_closing);
    }

    public function test_trip_edit_passes_the_points_and_the_default_closing_line(): void
    {
        $this->actingAsAdmin();
        $second = TripFitPoint::factory()->fits()->create(['trip_id' => $this->trip->id, 'order' => 2]);
        $first = TripFitPoint::factory()->fits()->create(['trip_id' => $this->trip->id, 'order' => 1]);

        $this->get(route('admin.trips.edit', $this->trip))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Trip/Edit')
                ->has('trip.fit_points', 2)
                ->where('trip.fit_points.0.id', $first->id)
                ->where('trip.fit_points.1.id', $second->id)
                ->where('fitClosingLineDefault', Trip::defaultFitClosingLine())
            );
    }

    // Validation

    public function test_trip_update_requires_text_in_every_row(): void
    {
        $this->actingAsAdmin();

        $this->update([
            'fit_points' => ['fits' => $this->rows('Goed', '   '), 'does_not_fit' => $this->rows('')],
        ])->assertSessionHasErrors([
            'fit_points.fits.1.text' => trans('validation.custom')['fit_points.*.*.text.required'],
            'fit_points.does_not_fit.0.text' => trans('validation.custom')['fit_points.*.*.text.required'],
        ]);

        $this->assertSame(0, $this->trip->fitPoints()->count());
    }

    public function test_trip_update_accepts_a_point_of_the_maximum_length(): void
    {
        $this->actingAsAdmin();

        $this->update([
            'fit_points' => ['fits' => $this->rows(Str::repeat('a', TripFitPoint::MAX_TEXT_LENGTH))],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $this->trip->fitPoints()->count());
    }

    public function test_trip_update_rejects_a_point_that_is_too_long(): void
    {
        $this->actingAsAdmin();

        $this->update([
            'fit_points' => ['does_not_fit' => $this->rows(Str::repeat('a', TripFitPoint::MAX_TEXT_LENGTH + 1))],
        ])->assertSessionHasErrors([
            'fit_points.does_not_fit.0.text' => str_replace(':max', (string) TripFitPoint::MAX_TEXT_LENGTH, trans('validation.custom')['fit_points.*.*.text.max']),
        ]);
    }

    public function test_trip_update_accepts_the_maximum_number_of_points_per_kind(): void
    {
        $this->actingAsAdmin();
        $rows = $this->rows(...array_map(fn (int $n) => "Punt {$n}", range(1, TripFitPoint::MAX_PER_KIND)));

        $this->update(['fit_points' => ['fits' => $rows, 'does_not_fit' => $rows]])->assertSessionHasNoErrors();

        $this->assertSame(2 * TripFitPoint::MAX_PER_KIND, $this->trip->fitPoints()->count());
    }

    public function test_trip_update_rejects_more_points_of_one_kind_than_the_maximum(): void
    {
        $this->actingAsAdmin();
        $rows = $this->rows(...array_map(fn (int $n) => "Punt {$n}", range(1, TripFitPoint::MAX_PER_KIND + 1)));

        $this->update(['fit_points' => ['does_not_fit' => $rows]])->assertSessionHasErrors([
            'fit_points.does_not_fit' => str_replace(':max', (string) TripFitPoint::MAX_PER_KIND, trans('validation.custom')['fit_points.*.max']),
        ]);

        $this->assertSame(0, $this->trip->fitPoints()->count());
    }

    public function test_switching_the_block_on_requires_a_point_that_fits(): void
    {
        $this->actingAsAdmin();

        $this->update([
            'show_fit_points' => '1',
            'fit_points' => ['does_not_fit' => $this->rows('Je wilt snel ter plaatse zijn')],
        ])->assertSessionHasErrors([
            'fit_points.fits' => trans('validation.custom')['fit_points.fits.required_if_accepted'],
        ]);

        $this->assertFalse($this->trip->fresh()->show_fit_points);
    }

    public function test_the_block_switched_off_needs_no_points(): void
    {
        $this->actingAsAdmin();

        $this->update([
            'show_fit_points' => '0',
            'fit_points' => ['does_not_fit' => $this->rows('Je wilt snel ter plaatse zijn')],
        ])->assertSessionHasNoErrors();
    }

    public function test_trip_update_rejects_a_closing_line_that_is_too_long(): void
    {
        $this->actingAsAdmin();

        $this->update(['fit_closing_line' => Str::repeat('a', Trip::MAX_FIT_CLOSING_LINE_LENGTH + 1)])
            ->assertSessionHasErrors('fit_closing_line');
    }

    public function test_trip_update_rejects_an_unknown_kind(): void
    {
        $this->actingAsAdmin();

        $this->update(['fit_points' => ['maybe' => $this->rows('Misschien')]])->assertSessionHasErrors('fit_points');
    }

    // Deleting

    public function test_force_deleting_a_trip_deletes_its_points(): void
    {
        $points = TripFitPoint::factory()->count(2)->create(['trip_id' => $this->trip->id]);
        $otherTripPoint = TripFitPoint::factory()->create();

        $this->trip->forceDelete();

        $points->each(fn (TripFitPoint $point) => $this->assertModelMissing($point));
        $this->assertModelExists($otherTripPoint);
    }

    public function test_soft_deleting_a_trip_keeps_its_points_for_a_restore(): void
    {
        $point = TripFitPoint::factory()->create(['trip_id' => $this->trip->id]);

        $this->trip->delete();
        $this->assertModelExists($point);

        $this->trip->restore();
        $this->assertSame([$point->id], $this->trip->fitPoints()->pluck('id')->all());
    }

    // The trip page

    public function test_trip_show_passes_the_points_per_kind_in_their_order_when_the_block_is_on(): void
    {
        $this->trip->update(['show_fit_points' => true]);
        TripFitPoint::factory()->fits()->create(['trip_id' => $this->trip->id, 'text' => 'Tweede', 'order' => 2]);
        TripFitPoint::factory()->fits()->create(['trip_id' => $this->trip->id, 'text' => 'Eerste', 'order' => 1]);
        TripFitPoint::factory()->doesNotFit()->create(['trip_id' => $this->trip->id, 'text' => 'Minder', 'order' => 1]);

        $this->get(route('trips.show', $this->trip))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Trip/Show')
                ->where('fitPoints', [
                    'fits' => ['Eerste', 'Tweede'],
                    'doesNotFit' => ['Minder'],
                    'closingLine' => Trip::defaultFitClosingLine(),
                ])
                // Only ready for display, not twice
                ->missing('trip.fit_points')
                ->missing('trip.show_fit_points')
                ->missing('trip.fit_closing_line')
            );
    }

    public function test_trip_show_passes_the_trips_own_closing_line(): void
    {
        $this->trip->update(['show_fit_points' => true, 'fit_closing_line' => 'Een eigen slotzin.']);
        TripFitPoint::factory()->fits()->create(['trip_id' => $this->trip->id]);

        $this->get(route('trips.show', $this->trip))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('fitPoints.closingLine', 'Een eigen slotzin.'));
    }

    public function test_trip_show_passes_no_block_when_it_is_switched_off(): void
    {
        $this->trip->update(['show_fit_points' => false]);
        TripFitPoint::factory()->fits()->create(['trip_id' => $this->trip->id]);

        $this->get(route('trips.show', $this->trip))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('fitPoints', null));
    }
}
