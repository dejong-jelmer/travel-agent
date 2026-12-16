<?php

namespace Tests\Feature;

use App\Http\Requests\StoreDestinationRequest;
use App\Models\Destination;
use App\Models\Trip;
use App\Models\User;
use App\Services\CountryService;
use Database\Seeders\CountrySeeder;
use Database\Seeders\DestinationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DestinationPracticalFactsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CountrySeeder::class);
        CountryService::resetUniquePool();
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function facts(int $count): array
    {
        return array_map(fn (int $n) => ['label' => "Label {$n}", 'value' => "Waarde {$n}"], range(1, $count));
    }

    private function update(Destination $destination, array $facts): \Illuminate\Testing\TestResponse
    {
        $this->actingAs(User::factory()->admin()->create());

        return $this->put(route('admin.destinations.update', $destination), [
            'country_code' => $destination->country_code,
            'region' => $destination->region,
            'travel_info' => null,
            'practical_facts' => $facts,
        ]);
    }

    private function tripTo(Destination ...$destinations): Trip
    {
        $trip = Trip::factory()->create();
        $trip->destinations()->attach(array_map(fn (Destination $d) => $d->id, $destinations));

        return $trip;
    }

    public function test_admin_saves_the_facts_in_the_submitted_order(): void
    {
        $destination = Destination::factory()->create(['country_code' => 'IT', 'region' => null]);
        $facts = [['label' => 'Stopcontact', 'value' => 'Type L.'], ['label' => 'Betalen', 'value' => 'Met de euro.']];

        $this->update($destination, $facts)->assertSessionHasNoErrors()->assertRedirect(route('admin.destinations.index'));

        $this->assertSame($facts, $destination->refresh()->practical_facts);
    }

    public function test_admin_can_create_a_destination_with_facts(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.destinations.store'), [
            'country_code' => 'IT',
            'region' => null,
            'travel_info' => null,
            'practical_facts' => $this->facts(2),
        ])->assertSessionHasNoErrors();

        $this->assertSame($this->facts(2), Destination::where('country_code', 'IT')->sole()->practical_facts);
    }

    public function test_saving_without_facts_stores_none(): void
    {
        $destination = Destination::factory()->withPracticalFacts()->create(['country_code' => 'IT', 'region' => null]);

        $this->update($destination, [])->assertSessionHasNoErrors();

        $this->assertNull($destination->refresh()->practical_facts);
    }

    public function test_the_edit_page_passes_the_facts(): void
    {
        $destination = Destination::factory()->withPracticalFacts($this->facts(2))->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.destinations.edit', $destination))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('destination.practical_facts', $this->facts(2)));
    }

    public function test_facts_at_the_limits_are_accepted(): void
    {
        $facts = array_map(fn () => [
            'label' => Str::repeat('a', Destination::MAX_PRACTICAL_FACT_LABEL_LENGTH),
            'value' => Str::repeat('b', Destination::MAX_PRACTICAL_FACT_VALUE_LENGTH),
        ], range(1, Destination::MAX_PRACTICAL_FACTS));

        $this->update(Destination::factory()->create(['region' => null]), $facts)->assertSessionHasNoErrors();
    }

    public function test_more_facts_than_the_maximum_are_rejected(): void
    {
        $this->update(Destination::factory()->create(['region' => null]), $this->facts(Destination::MAX_PRACTICAL_FACTS + 1))
            ->assertSessionHasErrors('practical_facts');
    }

    public function test_a_fact_needs_a_short_label_and_value(): void
    {
        $destination = Destination::factory()->create(['region' => null]);

        $this->update($destination, [
            ['label' => '', 'value' => 'Waarde'],
            ['label' => 'Label', 'value' => ''],
            ['label' => Str::repeat('a', Destination::MAX_PRACTICAL_FACT_LABEL_LENGTH + 1), 'value' => 'Waarde'],
            ['label' => 'Label', 'value' => Str::repeat('b', Destination::MAX_PRACTICAL_FACT_VALUE_LENGTH + 1)],
        ])->assertSessionHasErrors([
            'practical_facts.0.label', 'practical_facts.1.value', 'practical_facts.2.label', 'practical_facts.3.value',
        ]);

        $this->assertNull($destination->refresh()->practical_facts);
    }

    public function test_a_fact_with_other_keys_is_rejected(): void
    {
        $this->update(Destination::factory()->create(['region' => null]), [['label' => 'L', 'value' => 'W', 'icon' => 'x']])
            ->assertSessionHasErrors('practical_facts.0');
    }

    public function test_the_trip_page_shows_the_facts_of_its_destination_without_a_link(): void
    {
        $italy = Destination::factory()->withPracticalFacts($this->facts(3))
            ->create(['country_code' => 'IT', 'region' => null, 'name' => 'Italië']);

        $this->get(route('trips.show', $this->tripTo($italy)))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('practical', [['name' => 'Italië', 'facts' => $this->facts(3), 'pageUrl' => null]]));
    }

    public function test_the_link_goes_along_only_with_a_published_page(): void
    {
        $italy = Destination::factory()->withPracticalFacts()
            ->create(['country_code' => 'IT', 'region' => null, 'page_url' => '/bestemmingen/italie']);
        $trip = $this->tripTo($italy);

        $this->get(route('trips.show', $trip))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('practical.0.pageUrl', null));

        $italy->update(['page_published' => true]);

        $this->get(route('trips.show', $trip))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('practical.0.pageUrl', '/bestemmingen/italie'));

        $italy->update(['page_url' => null]);

        $this->get(route('trips.show', $trip))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('practical.0.pageUrl', null));
    }

    public function test_a_destination_without_facts_gives_no_block(): void
    {
        $destination = Destination::factory()->withTravelInfo()->create(['region' => null]);

        $this->get(route('trips.show', $this->tripTo($destination)))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('practical', []));
    }

    public function test_a_trip_without_destination_gives_no_block(): void
    {
        $this->get(route('trips.show', Trip::factory()->create()))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('practical', []));
    }

    public function test_a_region_without_facts_gets_those_of_its_country_once(): void
    {
        $france = Destination::factory()->withPracticalFacts($this->facts(2))
            ->create(['country_code' => 'FR', 'region' => null, 'name' => 'Frankrijk']);
        $dordogne = Destination::factory()->create(['country_code' => 'FR', 'region' => 'Dordogne', 'name' => 'Frankrijk']);

        $this->get(route('trips.show', $this->tripTo($dordogne, $france)))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('practical', [['name' => 'Frankrijk', 'facts' => $this->facts(2), 'pageUrl' => null]]));
    }

    public function test_a_region_with_facts_of_its_own_uses_those(): void
    {
        Destination::factory()->withPracticalFacts($this->facts(2))
            ->create(['country_code' => 'FR', 'region' => null, 'name' => 'Frankrijk']);
        $dordogne = Destination::factory()->withPracticalFacts($this->facts(1))
            ->create(['country_code' => 'FR', 'region' => 'Dordogne', 'name' => 'Frankrijk']);

        $this->get(route('trips.show', $this->tripTo($dordogne)))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('practical', [['name' => 'Dordogne', 'facts' => $this->facts(1), 'pageUrl' => null]]));
    }

    public function test_the_trip_page_sends_no_travel_info(): void
    {
        $destination = Destination::factory()->withTravelInfo()->withPracticalFacts()->create(['region' => null]);

        $this->get(route('trips.show', $this->tripTo($destination)))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->missing('travelInfoSections')
                ->has('trip.destinations.0', fn (AssertableInertia $d) => $d
                    ->missing('travel_info')
                    ->missing('practical_facts')
                    ->missing('page_url')
                    ->missing('page_published')
                    ->etc()));
    }

    public function test_the_seeded_facts_of_italy_pass_the_validation(): void
    {
        $this->seed(DestinationSeeder::class);

        $italy = Destination::where('country_code', 'IT')->whereNull('region')->sole();
        $this->assertSame(DestinationSeeder::ITALY_PRACTICAL_FACTS, $italy->practical_facts);
        $this->assertNull(Destination::where('country_code', 'NL')->sole()->practical_facts);

        $validator = Validator::make(
            ['practical_facts' => $italy->practical_facts],
            array_intersect_key((new StoreDestinationRequest)->rules(), array_flip([
                'practical_facts', 'practical_facts.*', 'practical_facts.*.label', 'practical_facts.*.value',
            ])),
        );
        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }
}
