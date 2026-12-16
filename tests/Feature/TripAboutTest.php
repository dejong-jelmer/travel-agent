<?php

namespace Tests\Feature;

use App\Enums\Trip\TimetableDirection;
use App\Enums\Trip\TripFormat;
use App\Enums\Trip\TripType;
use App\Enums\UserRole;
use App\Models\Destination;
use App\Models\SleepingOption;
use App\Models\Trip;
use App\Models\TripTimetableRow;
use App\Models\TripTip;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The "over deze reis" section: what the trip page gets, how the trip form saves it, and the shared sleeping options.
 */
class TripAboutTest extends TestCase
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
        $this->trip = Trip::factory()->create(['practical_info' => [], 'about_title' => null]);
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

    private function update(array $overrides): \Illuminate\Testing\TestResponse
    {
        // Refreshed, as a save gives the trip a new slug from its new name
        return $this->post(route('admin.trips.update', $this->trip->refresh()), $this->baseTripData($overrides));
    }

    /**
     * @return \Closure(AssertableInertia): AssertableInertia
     */
    private function about(\Closure $assert): \Closure
    {
        return fn (AssertableInertia $page) => $page->component('Trip/Show')->has('about', $assert);
    }

    // The trip page

    public function test_the_section_is_left_out_when_every_block_is_empty(): void
    {
        $this->trip->update(['about_title' => 'De reis heen en terug', 'timetable_disclaimer' => 'Een eigen disclaimer.']);

        $this->get(route('trips.show', $this->trip))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('about', null));
    }

    public function test_only_the_blocks_with_content_go_along(): void
    {
        $this->trip->update([
            'about_title' => 'De reis heen en terug',
            'practical_info' => ['travel_period' => 'Het hele jaar', 'local_transport' => '<p>Te voet.</p>'],
        ]);

        $this->get(route('trips.show', $this->trip))->assertInertia($this->about(fn (AssertableInertia $about) => $about
            ->where('title', 'De reis heen en terug')
            ->where('period', [['label' => 'Reisperiode', 'text' => 'Het hele jaar']])
            ->where('outward', null)
            ->where('return', null)
            ->where('tips', [])
            ->where('sleeping', null)
            ->where('timetable', null)
            ->where('localTransport', ['title' => 'Vervoer ter plaatse', 'html' => '<p>Te voet.</p>'])
            ->where('accommodation', null)
            ->where('additional', null)
        ));
    }

    public function test_a_trip_without_a_heading_gets_none(): void
    {
        $this->trip->update(['practical_info' => ['outward_journey' => '<p>Met de nachttrein.</p>']]);

        $this->get(route('trips.show', $this->trip))->assertInertia($this->about(fn (AssertableInertia $about) => $about
            ->where('title', null)
            ->where('outward', ['title' => 'Heenreis', 'html' => '<p>Met de nachttrein.</p>'])
            ->etc()
        ));
    }

    public function test_the_page_gets_the_texts_only_ready_for_display(): void
    {
        $this->trip->update(['practical_info' => ['travel_period' => 'Het hele jaar'], 'route_exceptions' => 'Op zondag geen minicabine.']);

        $this->get(route('trips.show', $this->trip))->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('trip.practical_info')
            ->missing('trip.about_title')
            ->missing('trip.route_exceptions')
            ->missing('trip.timetable_disclaimer')
            ->missing('practicalSections')
        );
    }

    public function test_the_tips_go_along_in_their_order(): void
    {
        TripTip::factory()->create(['trip_id' => $this->trip->id, 'title' => 'Tweede', 'text' => 'B', 'order' => 2]);
        TripTip::factory()->create(['trip_id' => $this->trip->id, 'title' => 'Eerste', 'text' => 'A', 'order' => 1]);

        $this->get(route('trips.show', $this->trip))->assertInertia($this->about(fn (AssertableInertia $about) => $about
            ->where('tips', [['title' => 'Eerste', 'text' => 'A'], ['title' => 'Tweede', 'text' => 'B']])
            ->etc()
        ));
    }

    public function test_the_timetable_goes_along_per_direction_with_the_default_disclaimer(): void
    {
        TripTimetableRow::factory()->outbound()->create(['trip_id' => $this->trip->id, 'station' => 'Utrecht Centraal', 'time' => '19:32', 'order' => 2]);
        TripTimetableRow::factory()->outbound()->create(['trip_id' => $this->trip->id, 'station' => 'Amsterdam Centraal', 'time' => '19:00', 'order' => 1]);
        TripTimetableRow::factory()->return()->create(['trip_id' => $this->trip->id, 'station' => 'Arnhem Centraal', 'time' => '08:43', 'order' => 1]);

        $this->get(route('trips.show', $this->trip))->assertInertia($this->about(fn (AssertableInertia $about) => $about
            ->where('timetable', [
                'outbound' => [
                    ['station' => 'Amsterdam Centraal', 'time' => '19:00'],
                    ['station' => 'Utrecht Centraal', 'time' => '19:32'],
                ],
                'return' => [['station' => 'Arnhem Centraal', 'time' => '08:43']],
                'disclaimer' => config('trip-about.timetable_disclaimer'),
            ])
            ->etc()
        ));
    }

    public function test_the_timetable_takes_the_trips_own_disclaimer(): void
    {
        $this->trip->update(['timetable_disclaimer' => 'Een eigen disclaimer.']);
        TripTimetableRow::factory()->outbound()->create(['trip_id' => $this->trip->id]);

        $this->get(route('trips.show', $this->trip))->assertInertia($this->about(fn (AssertableInertia $about) => $about
            ->where('timetable.disclaimer', 'Een eigen disclaimer.')
            ->where('timetable.return', [])
            ->etc()
        ));
    }

    public function test_the_sleeping_options_go_along_in_the_trips_order_with_their_notes_and_the_route_exceptions(): void
    {
        $minicabin = SleepingOption::factory()->withNote('Het bed is 190 cm lang.')->create(['label' => 'Minicabine']);
        $couchette = SleepingOption::factory()->create(['label' => 'Ligrijtuig voor zes']);
        $sleeper = SleepingOption::factory()->withNote('Niet op deze route.')->create(['label' => 'Slaaprijtuig']);
        $this->trip->sleepingOptions()->attach([$minicabin->id => ['order' => 2], $couchette->id => ['order' => 1]]);
        $this->trip->update(['route_exceptions' => 'Op zondag rijdt er geen minicabine.']);

        $this->get(route('trips.show', $this->trip))->assertInertia($this->about(fn (AssertableInertia $about) => $about
            ->where('sleeping.options', [
                $couchette->only(['id', 'label', ...SleepingOption::COMPARISON_FIELDS]),
                $minicabin->only(['id', 'label', ...SleepingOption::COMPARISON_FIELDS]),
            ])
            // The note of an option the trip does not offer stays out
            ->where('sleeping.notes', ['Het bed is 190 cm lang.', 'Op zondag rijdt er geen minicabine.'])
            ->etc()
        ));
        $this->assertModelExists($sleeper);
    }

    public function test_a_day_train_trip_without_sleeping_options_gets_no_comparison(): void
    {
        SleepingOption::factory()->withNote()->create();
        $this->trip->update([
            'practical_info' => ['outward_journey' => '<p>Met de dagtrein.</p>'],
            'route_exceptions' => 'Een regel zonder slaapopties.',
        ]);

        $this->get(route('trips.show', $this->trip))->assertInertia($this->about(fn (AssertableInertia $about) => $about
            ->where('sleeping', null)
            ->etc()
        ));
    }

    // Saving

    public function test_admin_can_create_a_trip_with_the_whole_section(): void
    {
        $this->actingAsAdmin();
        [$first, $second] = SleepingOption::factory(2)->create();

        $this->post(route('admin.trips.store'), $this->baseTripData([
            'about_title' => 'De reis heen en terug',
            'practical_info' => ['travel_period' => 'Het hele jaar', 'outward_journey' => '<p>Heen.</p>'],
            'tips' => [['title' => 'Oordopjes', 'text' => '<p>Neem ze <strong>mee</strong>.</p>']],
            'timetable' => ['outbound' => [['station' => 'Amsterdam Centraal', 'time' => '19:00']]],
            'sleeping_options' => [$second->id, $first->id],
            'route_exceptions' => 'Op zondag geen minicabine.',
        ]))->assertSessionHasNoErrors();

        $trip = Trip::latest('id')->first();

        $this->assertSame('De reis heen en terug', $trip->about_title);
        $this->assertSame('Het hele jaar', $trip->practical_info['travel_period']);
        $this->assertSame([['Oordopjes', '<p>Neem ze <strong>mee</strong>.</p>', 1]], $trip->tips->map(fn (TripTip $tip) => [$tip->title, $tip->text, $tip->order])->all());
        $this->assertSame([['outbound', 'Amsterdam Centraal', '19:00', 1]], $this->storedRows($trip));
        $this->assertSame([$second->id, $first->id], $trip->sleepingOptions->modelKeys());
        $this->assertSame('Op zondag geen minicabine.', $trip->route_exceptions);
    }

    public function test_trip_update_saves_the_tips_in_the_new_order_and_leaves_out_removed_ones(): void
    {
        $this->actingAsAdmin();
        TripTip::factory()->count(3)->withIncrementingOrder()->create(['trip_id' => $this->trip->id]);
        $otherTripTip = TripTip::factory()->create();

        $this->update(['tips' => [
            ['title' => 'Tweede', 'text' => 'B'],
            ['title' => 'Eerste', 'text' => 'A'],
        ]])->assertSessionHasNoErrors();

        $this->assertSame(
            [['Tweede', 'B', 1], ['Eerste', 'A', 2]],
            $this->trip->tips()->get()->map(fn (TripTip $tip) => [$tip->title, $tip->text, $tip->order])->all(),
        );
        $this->assertModelExists($otherTripTip);
    }

    public function test_trip_update_accepts_four_tips_and_rejects_a_fifth(): void
    {
        $this->actingAsAdmin();
        $tips = array_fill(0, TripTip::MAX_PER_TRIP, ['title' => 'Tip', 'text' => 'Tekst']);

        $this->update(['tips' => $tips])->assertSessionHasNoErrors();
        $this->update(['tips' => [...$tips, ['title' => 'Tip', 'text' => 'Tekst']]])->assertSessionHasErrors('tips');
    }

    public function test_trip_update_requires_a_title_and_a_text_in_every_tip(): void
    {
        $this->actingAsAdmin();

        $this->update(['tips' => [['title' => '', 'text' => '']]])
            ->assertSessionHasErrors(['tips.0.title', 'tips.0.text']);

        // A text left empty in the editor
        $this->update(['tips' => [['title' => 'Oordopjes', 'text' => '<p> </p>']]])
            ->assertSessionHasErrors('tips.0.text');
    }

    public function test_trip_update_saves_the_timetable_per_direction_in_the_submitted_order(): void
    {
        $this->actingAsAdmin();
        TripTimetableRow::factory()->count(2)->create(['trip_id' => $this->trip->id]);

        $this->update(['timetable' => [
            'outbound' => [['station' => 'Utrecht Centraal', 'time' => '19:32'], ['station' => 'Arnhem Centraal', 'time' => '20:08']],
            'return' => [['station' => 'Amsterdam Centraal', 'time' => '09:59']],
        ]])->assertSessionHasNoErrors();

        $this->assertSame([
            ['outbound', 'Utrecht Centraal', '19:32', 1],
            ['outbound', 'Arnhem Centraal', '20:08', 2],
            ['return', 'Amsterdam Centraal', '09:59', 1],
        ], $this->storedRows($this->trip));
    }

    public function test_trip_update_without_rows_deletes_the_timetable(): void
    {
        $this->actingAsAdmin();
        TripTimetableRow::factory()->count(2)->create(['trip_id' => $this->trip->id]);

        // FormData leaves out empty lists, so the timetable is missing altogether
        $this->update([])->assertSessionHasNoErrors();

        $this->assertSame(0, $this->trip->timetableRows()->count());
    }

    public function test_trip_update_rejects_a_row_without_a_valid_time_and_too_many_rows(): void
    {
        $this->actingAsAdmin();

        $this->update(['timetable' => ['outbound' => [['station' => 'Utrecht Centraal', 'time' => '25:00']]]])
            ->assertSessionHasErrors('timetable.outbound.0.time');

        $rows = array_fill(0, TripTimetableRow::MAX_PER_DIRECTION + 1, ['station' => 'Utrecht Centraal', 'time' => '19:32']);
        $this->update(['timetable' => ['return' => $rows]])->assertSessionHasErrors('timetable.return');
    }

    public function test_trip_update_rejects_an_unknown_direction(): void
    {
        $this->actingAsAdmin();

        $this->update(['timetable' => ['sideways' => [['station' => 'Utrecht Centraal', 'time' => '19:32']]]])
            ->assertSessionHasErrors('timetable');
    }

    public function test_trip_update_links_the_sleeping_options_in_the_submitted_order(): void
    {
        $this->actingAsAdmin();
        [$first, $second, $third] = SleepingOption::factory(3)->create();
        $this->trip->sleepingOptions()->attach([$first->id => ['order' => 1], $second->id => ['order' => 2]]);

        $this->update(['sleeping_options' => [(string) $third->id, (string) $first->id]])->assertSessionHasNoErrors();

        $this->assertSame([$third->id, $first->id], $this->trip->sleepingOptions()->get()->modelKeys());
        $this->assertSame([1, 2], $this->trip->sleepingOptions()->get()->pluck('pivot.order')->all());
    }

    public function test_trip_update_rejects_an_unknown_or_repeated_sleeping_option(): void
    {
        $this->actingAsAdmin();
        $option = SleepingOption::factory()->create();

        $this->update(['sleeping_options' => [$option->id + 1]])->assertSessionHasErrors('sleeping_options.0');
        $this->update(['sleeping_options' => [$option->id, $option->id]])->assertSessionHasErrors('sleeping_options.0');
    }

    public function test_trip_update_keeps_the_travel_period_short_and_rejects_unknown_texts(): void
    {
        $this->actingAsAdmin();

        $this->update(['practical_info' => ['travel_period' => str_repeat('a', 161)]])
            ->assertSessionHasErrors('practical_info.travel_period');
        $this->update(['practical_info' => ['outbound_return' => '<p>Oud veld.</p>']])
            ->assertSessionHasErrors('practical_info');
    }

    public function test_trip_update_clears_the_heading_so_the_section_has_none(): void
    {
        $this->actingAsAdmin();
        $this->trip->update(['about_title' => 'De reis heen en terug']);

        $this->update(['about_title' => ''])->assertSessionHasNoErrors();

        $this->assertNull($this->trip->refresh()->about_title);
    }

    public function test_the_trip_forms_get_the_sleeping_options_and_the_defaults(): void
    {
        $this->actingAsAdmin();
        $option = SleepingOption::factory()->create(['label' => 'Minicabine']);
        $this->trip->sleepingOptions()->attach($option->id, ['order' => 1]);

        $defaults = [
            'title' => config('trip-about.title'),
            'timetable_disclaimer' => config('trip-about.timetable_disclaimer'),
        ];

        $this->get(route('admin.trips.create'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sleepingOptionOptions', [['id' => $option->id, 'name' => 'Minicabine']])
            ->where('aboutDefaults', $defaults)
        );
        $this->get(route('admin.trips.edit', $this->trip))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('trip.sleeping_options.0.id', $option->id)
            ->where('aboutDefaults', $defaults)
        );
    }

    public function test_force_deleting_a_trip_deletes_its_tips_rows_and_links(): void
    {
        $option = SleepingOption::factory()->create();
        $tip = TripTip::factory()->create(['trip_id' => $this->trip->id]);
        $row = TripTimetableRow::factory()->create(['trip_id' => $this->trip->id]);
        $this->trip->sleepingOptions()->attach($option->id, ['order' => 1]);

        $this->trip->forceDelete();

        $this->assertModelMissing($tip);
        $this->assertModelMissing($row);
        $this->assertDatabaseMissing('sleeping_option_trip', ['sleeping_option_id' => $option->id]);
        $this->assertModelExists($option);
    }

    // The shared sleeping options

    public function test_admin_can_list_create_update_and_delete_a_sleeping_option(): void
    {
        $this->actingAsAdmin();
        $fields = ['label' => 'Minicabine', 'space' => 'Eigen cabine', 'lockable' => 'Ja', 'washing' => 'Gedeeld',
            'bed' => '190 bij 63,5 cm', 'breakfast' => 'Eenvoudig', 'note' => null];

        $this->post(route('admin.sleeping-options.store'), $fields)
            ->assertRedirect(route('admin.sleeping-options.index'));
        $option = SleepingOption::sole();
        $this->assertSame($fields, $option->only(array_keys($fields)));
        $this->trip->sleepingOptions()->attach($option->id, ['order' => 1]);

        $this->get(route('admin.sleeping-options.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/SleepingOptions/Index')
            ->where('options.0.trips_count', 1)
        );
        $this->get(route('admin.sleeping-options.edit', $option))->assertOk();

        $this->put(route('admin.sleeping-options.update', $option), [...$fields, 'note' => 'Lang? Kies een benedenbed.'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Lang? Kies een benedenbed.', $option->refresh()->note);

        // A trip that offered it no longer does
        $this->delete(route('admin.sleeping-options.destroy', $option))->assertRedirect(route('admin.sleeping-options.index'));
        $this->assertModelMissing($option);
        $this->assertSame(0, $this->trip->sleepingOptions()->count());
    }

    public function test_a_sleeping_option_needs_a_label_and_every_row_of_the_comparison(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.sleeping-options.store'), ['label' => ''])
            ->assertSessionHasErrors(['label', ...SleepingOption::COMPARISON_FIELDS]);
    }

    public function test_only_an_admin_manages_the_sleeping_options(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Guest]));

        $this->get(route('admin.sleeping-options.index'))->assertForbidden();
        $this->post(route('admin.sleeping-options.store'), [])->assertForbidden();
    }

    // The data migration

    public function test_the_migration_moves_the_old_texts_to_the_new_ones(): void
    {
        DB::table('trips')->where('id', $this->trip->id)->update([
            'about_title' => null,
            'practical_info' => json_encode([
                'travel_period' => '<p>Het hele jaar.</p>',
                'departure_dates' => '<p>Dagelijks:</p><ul><li><p>Amsterdam&nbsp;19:00</p></li><li><p>Utrecht 19:32</p></li></ul>',
                'outbound_return' => '<p>Heen en terug.</p>',
                'transport' => '<p>Te voet.</p>',
                'accommodation' => null,
                'additional' => '<p>VeronaCard.</p>',
            ]),
        ]);
        $empty = Trip::factory()->create(['practical_info' => [], 'about_title' => null]);

        (require database_path('migrations/2026_12_16_120004_restructure_practical_info_of_trips.php'))->up();

        $this->assertSame([
            'travel_period' => 'Het hele jaar.',
            'departure_dates' => 'Dagelijks: Amsterdam 19:00 Utrecht 19:32',
            'outward_journey' => '<p>Heen en terug.</p>',
            'return_journey' => null,
            'local_transport' => '<p>Te voet.</p>',
            'accommodation' => null,
            'additional' => '<p>VeronaCard.</p>',
        ], $this->trip->refresh()->practical_info);
        $this->assertSame(config('trip-about.title'), $this->trip->about_title);
        $this->assertNull($empty->refresh()->about_title);
    }

    /**
     * The timetable rows of a trip as [direction, station, time, order], outbound first, each in its order.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: int}>
     */
    private function storedRows(Trip $trip): array
    {
        return $trip->timetableRows()->get()
            ->sortBy(fn (TripTimetableRow $row) => [$row->direction === TimetableDirection::Outbound ? 0 : 1, $row->order])
            ->map(fn (TripTimetableRow $row) => [$row->direction->value, $row->station, $row->time, $row->order])
            ->values()
            ->all();
    }
}
