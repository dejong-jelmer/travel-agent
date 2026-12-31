<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\PriceCalculation;
use App\Models\Trip;
use App\Models\TripItem;
use App\Models\TripRequest;
use App\Models\User;
use App\Services\QuotePdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestView;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The quote made from a saved calculation of the price calculator.
 */
class QuoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-30 12:00');
        $this->actingAs(User::factory()->admin()->create());
    }

    /**
     * A quote as the page sends it.
     */
    private function payload(array $attributes = []): array
    {
        return [
            'customer_name' => 'Anne de Vries',
            'trip_name' => 'Bordeaux & de Dordogne',
            'departure_date' => '2027-05-12',
            'return_date' => '2027-05-17',
            'inclusions' => "Treinreis heen en terug in de 2e klasse\n\n  Alle overnachtingen inclusief ontbijt",
            'valid_until' => '2027-01-13',
            ...$attributes,
        ];
    }

    private function quoteView(PriceCalculation $calculation): TestView
    {
        return $this->view('pdf.quote', app(QuotePdfService::class)->viewData($calculation));
    }

    public function test_a_new_quote_starts_with_what_the_trip_and_the_request_tell(): void
    {
        $trip = Trip::factory()->create(['name' => 'Bordeaux']);
        TripItem::create(['trip_id' => $trip->id, 'type' => 'inclusion', 'item' => 'Treinreis heen en terug']);
        TripItem::create(['trip_id' => $trip->id, 'type' => 'exclusion', 'item' => 'Fietshuur']);
        $tripRequest = TripRequest::factory()->for($trip)->create(['name' => 'Anne de Vries']);
        $calculation = PriceCalculation::factory()->for($trip)->for($tripRequest)->create(['children' => 1, 'final_price' => 100000]);

        $this->get(route('admin.price-calculations.quote.edit', $calculation))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/PriceCalculations/Quote')
            ->where('calculation.travelers', 3)
            ->where('calculation.price', 100000)
            ->where('calculation.price_per_person', 33333)
            ->where('tripRequest', ['id' => $tripRequest->id, 'name' => 'Anne de Vries'])
            ->where('quote', [
                'customer_name' => null,
                'trip_name' => 'Bordeaux',
                'departure_date' => null,
                'return_date' => null,
                // In Dutch like the rest of the quote, while the admin works in English here
                'inclusions' => implode("\n", [
                    __('trip.item.inclusion.itinerary', locale: 'nl'),
                    __('trip.item.inclusion.train_reservations', locale: 'nl'),
                    'Treinreis heen en terug',
                ]),
                'valid_until' => '2027-01-13',
            ])
        );
    }

    public function test_a_quote_can_be_made_without_a_trip_or_a_request(): void
    {
        $calculation = PriceCalculation::factory()->create();

        $this->get(route('admin.price-calculations.quote.edit', $calculation))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tripRequest', null)
            ->where('quote.trip_name', null)
            // What every trip includes
            ->where('quote.inclusions', implode("\n", [
                __('trip.item.inclusion.itinerary', locale: 'nl'),
                __('trip.item.inclusion.train_reservations', locale: 'nl'),
            ]))
        );
        $this->put(route('admin.price-calculations.quote.update', $calculation), $this->payload())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.price-calculations.quote.edit', $calculation));

        // What is saved comes back on the page
        $this->get(route('admin.price-calculations.quote.edit', $calculation))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('quote', $this->payload())
        );
    }

    public function test_the_name_of_a_request_stays_with_the_request(): void
    {
        $tripRequest = TripRequest::factory()->create(['name' => 'Bram Jansen']);
        $calculation = PriceCalculation::factory()->for($tripRequest)->create(['customer_name' => 'Iemand anders']);

        $this->put(route('admin.price-calculations.quote.update', $calculation), $this->payload())->assertSessionHasNoErrors();

        $this->assertNull($calculation->refresh()->customer_name);
        $this->quoteView($calculation)->assertSee('Voor Bram Jansen');

        // So it is gone when the request is
        $tripRequest->delete();
        $this->quoteView($calculation->refresh())->assertDontSee('Voor ')->assertDontSee('Bram Jansen');
    }

    #[DataProvider('invalidFields')]
    public function test_a_quote_needs_valid_fields(string $field, ?string $value): void
    {
        $calculation = PriceCalculation::factory()->create();

        $this->put(route('admin.price-calculations.quote.update', $calculation), $this->payload([$field => $value]))
            ->assertSessionHasErrors([$field => __("price_calculation.quote_validation.{$field}")]);

        $this->assertNull($calculation->refresh()->valid_until);
    }

    public static function invalidFields(): array
    {
        return [
            'no trip name' => ['trip_name', ' '],
            'no departure date' => ['departure_date', null],
            'a departure in the past' => ['departure_date', '2026-05-12'],
            'a return before the departure' => ['return_date', '2027-05-11'],
            'nothing included' => ['inclusions', "\n "],
            'no longer valid' => ['valid_until', '2026-12-29'],
            'valid after the departure' => ['valid_until', '2027-05-13'],
        ];
    }

    public function test_the_quote_tells_the_customer_what_the_trip_is_and_costs(): void
    {
        $calculation = PriceCalculation::factory()->create([...$this->payload(), 'final_price' => 198050]);

        $this->quoteView($calculation)->assertSeeTextInOrder([
            'Offerte',
            '30 december 2026',
            'Bordeaux & de Dordogne',
            'Voor Anne de Vries',
            'Vertrek', 'woensdag 12 mei 2027',
            'Terugkomst', 'maandag 17 mei 2027',
            'Duur', '6 dagen',
            'Reizigers', '2 volwassenen',
            'Inbegrepen',
            'Treinreis heen en terug in de 2e klasse',
            'Alle overnachtingen inclusief ontbijt',
            'Reissom', '€ 1.970,50',
            'Bijdrage garantiefonds', '€ 10,00',
            'Totaalprijs', '€ 1.980,50',
            'Prijs per persoon', '€ 990,25',
            'Geldig tot en met', 'woensdag 13 januari 2027',
            'Alle prijzen zijn inclusief btw.',
            'Op deze reis is de bijzondere regeling voor reisbureaus van toepassing.',
            'Daarom zie je geen apart btw-bedrag op deze offerte.',
            'onder voorbehoud van beschikbaarheid',
            'Betalingsgarantie via STO Garant',
            'Dit aanbod valt onder de garantie van STO Garant.',
        ]);
    }

    public function test_the_quote_shows_one_price_without_a_contribution_to_the_guarantee_fund(): void
    {
        $calculation = PriceCalculation::factory()->create([
            ...$this->payload(),
            'final_price' => 198050,
            'fees_and_funds' => ['booking_fee' => 2500, 'guarantee_fund' => 0, 'emergency_fund' => 250],
        ]);

        $this->quoteView($calculation)
            ->assertSeeTextInOrder(['Totaalprijs', '€ 1.980,50'])
            ->assertDontSeeText('Reissom')
            ->assertDontSeeText('garantiefonds');
    }

    public function test_the_quote_counts_one_traveler_child_and_day(): void
    {
        $calculation = PriceCalculation::factory()->create([
            ...$this->payload(['return_date' => '2027-05-12']),
            'adults' => 1,
            'children' => 1,
        ]);

        $this->quoteView($calculation)
            ->assertSeeText('1 volwassene en 1 kind')
            ->assertSeeText('1 dag')
            ->assertSeeText('Gemiddeld per persoon');
    }

    public function test_the_quote_does_not_show_the_costs_and_margins(): void
    {
        $calculation = PriceCalculation::factory()->create([
            ...$this->payload(),
            'title' => 'Interne titel',
            'margin_basis_points' => 1750,
            'margin_amount' => 12300,
            'fee_per_person' => 4500,
        ]);

        $html = (string) $this->quoteView($calculation);

        // The total is 80000 / 0.825 + 12300 + 2 x 4500 + 3750 = 122020
        $this->assertStringContainsString('1.220,20', $html);
        foreach (['Interne titel', 'Treintickets', '800,00', '400,00', '17,5', '123,00', '45,00', '25,00', '2,50', 'marge'] as $internal) {
            $this->assertStringNotContainsStringIgnoringCase($internal, $html);
        }
    }

    public function test_the_quote_downloads_as_a_pdf(): void
    {
        $calculation = PriceCalculation::factory()->create($this->payload());

        $pdf = $this->get(route('admin.price-calculations.quote.pdf', $calculation))
            ->assertOk()
            ->assertDownload('offerte-bordeaux-de-dordogne.pdf')
            ->getContent();

        $this->assertStringStartsWith('%PDF-', $pdf);
        // Only the glyphs it uses of the font of the site, which is 150 kB per weight
        $this->assertMatchesRegularExpression('#/BaseFont\s*/[A-Z]{6}\+Poppins#', $pdf);
        $this->assertLessThan(150 * 1024, strlen($pdf));
    }

    public function test_there_is_no_pdf_before_the_quote_is_made(): void
    {
        $this->get(route('admin.price-calculations.quote.pdf', PriceCalculation::factory()->create()))->assertNotFound();
    }

    public function test_only_an_admin_can_see_and_make_quotes(): void
    {
        $calculation = PriceCalculation::factory()->create($this->payload());

        $this->actingAs(User::factory()->create(['role' => UserRole::Guest]));
        $this->get(route('admin.price-calculations.quote.edit', $calculation))->assertForbidden();
        $this->get(route('admin.price-calculations.quote.pdf', $calculation))->assertForbidden();
        $this->put(route('admin.price-calculations.quote.update', $calculation), $this->payload(['trip_name' => 'Anders']))->assertForbidden();

        $this->assertSame('Bordeaux & de Dordogne', $calculation->refresh()->trip_name);
    }

    public function test_the_customer_name_is_cleared_after_the_retention_period_of_a_request(): void
    {
        config(['privacy.trip_request.retention_years' => 1]);
        $old = $this->travelTo('2025-12-29', fn () => PriceCalculation::factory()->create($this->payload()));
        $recent = $this->travelTo('2025-12-31', fn () => PriceCalculation::factory()->create($this->payload()));
        $this->travelTo('2026-12-30 12:00');

        $this->artisan('quotes:clear-names')->assertSuccessful();

        $this->assertNull($old->refresh()->customer_name);
        $this->assertSame('Bordeaux & de Dordogne', $old->trip_name);
        $this->assertSame('2025-12-29', $old->updated_at->toDateString());
        $this->assertSame('Anne de Vries', $recent->refresh()->customer_name);
    }
}
