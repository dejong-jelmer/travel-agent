<?php

namespace Tests\Feature;

use App\Enums\SettingKey;
use App\Models\PriceCalculation;
use App\Models\Setting;
use App\Models\Trip;
use App\Models\TripRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Saving the calculations of the price calculator.
 */
class PriceCalculationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());

        Setting::set(SettingKey::BookingFee, '25.00');
        Setting::set(SettingKey::GuaranteeFund, '10.00');
        Setting::set(SettingKey::EmergencyFund, '2.50');
    }

    /**
     * A calculation as the page sends it, amounts in cents.
     */
    private function payload(array $attributes = []): array
    {
        return [
            'adults' => '2',
            'children' => 1,
            'cost_items' => [
                ['category' => 'train', 'label' => 'Trein', 'amount_per_person' => 42360, 'quantity' => 3, 'outside_margin' => false],
                ['category' => 'ticket', 'label' => 'Museum', 'amount_per_person' => 1500, 'quantity' => '2', 'outside_margin' => true, 'has_own_quantity' => true],
            ],
            'margin_percentage' => 12.5,
            'margin_amount' => 5000,
            'fee_per_person' => 7500,
            'final_price' => null,
            'eu_percentage' => 62.5,
            'title' => 'Bordeaux in juni',
            'trip_id' => '',
            'trip_request_id' => '',
            ...$attributes,
        ];
    }

    public function test_a_calculation_is_saved_with_its_price_and_the_funds_of_that_moment(): void
    {
        $tripRequest = TripRequest::factory()->create();

        $response = $this->post(route('admin.price-calculations.store'), $this->payload([
            'trip_id' => (string) $tripRequest->trip_id,
            'trip_request_id' => (string) $tripRequest->id,
        ]));

        $calculation = PriceCalculation::sole();
        $response->assertSessionHasNoErrors()->assertRedirect(route('admin.price-calculations.edit', $calculation));

        $this->assertSame('Bordeaux in juni', $calculation->title);
        $this->assertSame($tripRequest->trip_id, $calculation->trip_id);
        $this->assertSame($tripRequest->id, $calculation->trip_request_id);
        $this->assertSame([2, 1], [$calculation->adults, $calculation->children]);
        $this->assertEquals([
            ['category' => 'train', 'label' => 'Trein', 'amount_per_person' => 42360, 'quantity' => 3, 'outside_margin' => false, 'has_own_quantity' => false],
            ['category' => 'ticket', 'label' => 'Museum', 'amount_per_person' => 1500, 'quantity' => 2, 'outside_margin' => true, 'has_own_quantity' => true],
        ], $calculation->cost_items);
        $this->assertSame(1250, $calculation->margin_basis_points);
        $this->assertSame(62.5, $calculation->eu_percentage);
        $this->assertEquals(['booking_fee' => 2500, 'guarantee_fund' => 1000, 'emergency_fund' => 250], $calculation->fees_and_funds);
        // 127080 / 0.875 = 145234, + 3000 outside the margin, + 5000 margin, + 2 x 7500 fee, + 3750 fees and funds
        $this->assertSame(171984, $calculation->calculated_price);
        $this->assertSame(171984, $calculation->display_price);
    }

    public function test_a_saved_calculation_keeps_its_funds_when_the_settings_change(): void
    {
        $this->post(route('admin.price-calculations.store'), $this->payload());
        $calculation = PriceCalculation::sole();

        Setting::set(SettingKey::EmergencyFund, '5.00');

        $this->get(route('admin.price-calculations.edit', $calculation))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/PriceCalculator')
            ->where('savedCalculation.title', 'Bordeaux in juni')
            ->where('savedCalculation.eu_percentage', 62.5)
            ->where('fees_and_funds.emergency_fund', 250)
        );

        // Also when it is changed and saved again
        $this->put(route('admin.price-calculations.update', $calculation), $this->payload(['children' => 0]))->assertSessionHasNoErrors();
        $this->assertSame(171984, $calculation->refresh()->calculated_price);

        // A calculation that is made now, such as a copy, gets the funds of now
        $this->post(route('admin.price-calculations.store'), $this->payload(['title' => 'Bordeaux in juni (kopie)']));
        $this->assertSame(172234, PriceCalculation::firstWhere('title', 'Bordeaux in juni (kopie)')->calculated_price);
    }

    public function test_a_calculation_can_be_changed(): void
    {
        $calculation = PriceCalculation::factory()->for(Trip::factory())->create();

        $this->put(route('admin.price-calculations.update', $calculation), $this->payload([
            'title' => 'Zonder reis',
            'margin_percentage' => '0',
            'margin_amount' => null,
            'fee_per_person' => null,
            'final_price' => 120000,
        ]))->assertRedirect(route('admin.price-calculations.edit', $calculation));

        $calculation->refresh();
        $this->assertSame('Zonder reis', $calculation->title);
        $this->assertNull($calculation->trip_id);
        $this->assertNull($calculation->margin_amount);
        $this->assertSame(127080 + 3000 + 3750, $calculation->calculated_price);
        $this->assertSame(120000, $calculation->display_price);
    }

    public function test_every_field_that_is_wrong_gets_its_own_message(): void
    {
        app()->setLocale('nl');

        $this->withSession(['locale' => 'nl'])->post(route('admin.price-calculations.store'), $this->payload([
            'adults' => '',
            'cost_items' => [['category' => 'train', 'label' => '', 'amount_per_person' => 0, 'quantity' => '']],
            'margin_percentage' => '',
            'eu_percentage' => 101,
            'title' => '',
        ]))->assertSessionHasErrors([
            'adults' => 'Voer het aantal volwassenen in, minimaal 1.',
            'cost_items.0.label' => 'Voer een omschrijving in van maximaal 255 tekens.',
            'cost_items.0.amount_per_person' => 'Voer een geldig bedrag in.',
            'cost_items.0.quantity' => 'Voer een geldig aantal in.',
            'margin_percentage' => 'Voer een marge in van 0 tot en met 95%.',
            'eu_percentage' => 'Voer een percentage in van 0 tot en met 100.',
            'title' => 'Voer een titel in van maximaal 255 tekens.',
        ]);

        $this->assertDatabaseEmpty('price_calculations');
    }

    public function test_a_calculation_can_have_more_travelers_than_a_booking(): void
    {
        $payload = $this->payload(['adults' => 25]);
        $payload['cost_items'][0]['quantity'] = 26;

        $this->post(route('admin.price-calculations.store'), $payload)->assertSessionHasNoErrors();

        $this->assertSame(25, PriceCalculation::sole()->adults);
    }

    public function test_the_calculator_starts_with_what_a_request_tells(): void
    {
        $tripRequest = TripRequest::factory()->create(['name' => 'Anne de Vries', 'travelers_count' => 3]);

        $this->get(route('admin.price-calculator', ['trip_request' => $tripRequest->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('fromRequest', ['id' => $tripRequest->id, 'trip_id' => $tripRequest->trip_id, 'travelers_count' => 3])
            ->where('tripOptions.0', ['id' => (string) $tripRequest->trip_id, 'name' => $tripRequest->trip->name])
            ->where('requestOptions.0', ['id' => (string) $tripRequest->id, 'name' => 'Anne de Vries – '.$tripRequest->trip->name])
        );

        $this->get(route('admin.price-calculator', ['trip_request' => $tripRequest->id + 1]))->assertNotFound();
    }

    public function test_a_calculation_can_be_linked_to_the_open_requests_and_keeps_the_one_it_has(): void
    {
        $open = TripRequest::factory()->create();
        $converted = TripRequest::factory()->converted()->create();
        TripRequest::factory()->archived()->create();
        $calculation = PriceCalculation::factory()->for($converted)->create();

        $optionIds = fn (string $url) => collect($this->get($url)->inertiaProps('requestOptions'))->pluck('id')->sort()->values()->all();

        $this->assertSame([(string) $open->id], $optionIds(route('admin.price-calculator')));
        $this->assertSame([(string) $open->id, (string) $converted->id], $optionIds(route('admin.price-calculations.edit', $calculation)));
    }

    public function test_a_request_shows_the_calculations_made_for_it(): void
    {
        $tripRequest = TripRequest::factory()->create();
        $calculation = PriceCalculation::factory()->for($tripRequest)->create(['title' => 'Eerste klas', 'final_price' => 150000]);
        PriceCalculation::factory()->create();

        $this->get(route('admin.trip-requests.edit', $tripRequest))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('calculations', [['id' => $calculation->id, 'title' => 'Eerste klas', 'display_price' => 150000]])
        );
    }

    public function test_a_calculation_stays_when_its_request_is_deleted(): void
    {
        $tripRequest = TripRequest::factory()->create();
        $calculation = PriceCalculation::factory()->for($tripRequest)->for($tripRequest->trip)->create();

        $tripRequest->delete();

        $this->assertNull($calculation->refresh()->trip_request_id);
        $this->assertSame($tripRequest->trip_id, $calculation->trip_id);
    }

    public function test_the_list_finds_calculations_by_title_trip_and_request(): void
    {
        $tripRequest = TripRequest::factory()->create(['name' => 'Anne de Vries']);
        $bordeaux = Trip::factory()->create(['name' => 'Bordeaux']);

        $this->travelTo('2026-12-24 10:15:00');
        $forRequest = PriceCalculation::factory()->for($tripRequest)->create(['title' => 'Variant met hotel', 'children' => 1, 'final_price' => 90000]);
        $this->travelTo('2026-12-24 11:00:00');
        $forTrip = PriceCalculation::factory()->for($bordeaux)->create(['title' => 'Eerste klas']);

        $this->get(route('admin.price-calculations.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/PriceCalculations/Index')
            ->where('totalCalculations', 2)
            // The last one that was changed first
            ->where('calculations.data.0.id', $forTrip->id)
            ->where('calculations.data.1', [
                'id' => $forRequest->id,
                'title' => 'Variant met hotel',
                'trip' => null,
                'request' => 'Anne de Vries',
                'travelers' => 3,
                'price' => 90000,
                'updated_at' => $forRequest->updated_at_formatted,
            ])
        );

        $found = fn (array $query) => array_column($this->get(route('admin.price-calculations.index', $query))->inertiaProps('calculations.data'), 'id');

        $this->assertSame([$forRequest->id], $found(['search' => 'hotel']));
        $this->assertSame([$forRequest->id], $found(['search' => 'Anne']));
        $this->assertSame([$forTrip->id], $found(['search' => 'Bordeaux']));
        $this->assertSame([$forRequest->id, $forTrip->id], $found(['sort' => 'title', 'direction' => 'desc']));
        $this->assertSame([$forTrip->id, $forRequest->id], $found(['sort' => 'trip', 'direction' => 'desc']));
    }

    public function test_a_calculation_can_be_deleted(): void
    {
        $calculation = PriceCalculation::factory()->create();

        $this->delete(route('admin.price-calculations.destroy', $calculation))
            ->assertRedirect(route('admin.price-calculations.index'));

        $this->assertModelMissing($calculation);
    }
}
