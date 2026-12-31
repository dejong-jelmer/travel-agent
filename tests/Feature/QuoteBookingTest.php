<?php

namespace Tests\Feature;

use App\Enums\SettingKey;
use App\Enums\Trip\TripFormat;
use App\Enums\TripRequest\Status as TripRequestStatus;
use App\Models\Booking;
use App\Models\BookingContact;
use App\Models\PriceCalculation;
use App\Models\Setting;
use App\Models\Trip;
use App\Models\TripRequest;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Making a booking from a quote: the wizard starts with the quote, and the booking gets its price.
 */
class QuoteBookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-30 12:00');
        $this->actingAs(User::factory()->admin()->create());

        // Not those the quotes are made with, see PriceCalculationFactory
        Setting::set(SettingKey::BookingFee, '50.00');
        Setting::set(SettingKey::GuaranteeFund, '12.95');
        Setting::set(SettingKey::EmergencyFund, '5.00');
        // The day the quotes leave is still in the season
        Setting::set(SettingKey::BookingSeasonEnd, '2027-05-12');
    }

    private function quote(array $attributes = []): PriceCalculation
    {
        return PriceCalculation::factory()->create([
            'title' => 'Bordeaux in mei',
            'trip_id' => $attributes['trip_id'] ?? Trip::factory(),
            'trip_name' => 'Bordeaux & de Dordogne',
            'departure_date' => '2027-05-12',
            'return_date' => '2027-05-17',
            'inclusions' => 'Treinreis heen en terug',
            'valid_until' => '2027-01-13',
            ...$attributes,
        ]);
    }

    /**
     * The booking of a quote as the wizard sends it.
     */
    private function payload(PriceCalculation $quote): array
    {
        $traveler = ['first_name' => 'Anne', 'last_name' => 'de Vries', 'full_name' => 'Anne de Vries', 'nationality' => 'Nederlandse'];

        return [
            'price_calculation_id' => $quote->id,
            'trip' => ['id' => $quote->trip_id],
            'departure_date' => '2027-05-12',
            'return_date' => '2027-05-17',
            'travelers' => [
                'adults' => array_fill(0, $quote->adults, [...$traveler, 'birthdate' => '01-02-1980']),
                'children' => array_fill(0, $quote->children, [...$traveler, 'birthdate' => '01-02-2020']),
            ],
            'main_booker' => 0,
            'contact' => BookingContact::factory()->make()->toArray(),
            'cost_items' => $quote->cost_items,
            'margin_percentage' => $quote->margin_basis_points / 100,
            'margin_amount' => $quote->margin_amount,
            'fee_per_person' => $quote->fee_per_person,
            'final_price' => $quote->final_price,
            'has_confirmed' => true,
            'has_accepted_conditions' => true,
        ];
    }

    public function test_the_wizard_starts_with_the_quote_and_its_funds(): void
    {
        $tripRequest = TripRequest::factory()->create(['name' => 'Anne de Vries', 'email' => 'anne@example.com', 'phone' => '0612345678']);
        $quote = $this->quote(['trip_request_id' => $tripRequest->id, 'children' => 1, 'margin_amount' => 5000, 'final_price' => 150000]);

        $this->get(route('admin.bookings.create', ['price_calculation' => $quote->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/Booking/Create')
            ->where('fromRequest', null)
            ->where('fromQuote', [
                'id' => $quote->id,
                'title' => 'Bordeaux in mei',
                'trip_id' => $quote->trip_id,
                'departure_date' => '2027-05-12',
                'return_date' => '2027-05-17',
                'adults' => 2,
                'children' => 1,
                'cost_items' => $quote->cost_items,
                'margin_basis_points' => 1500,
                'margin_amount' => 5000,
                'fee_per_person' => null,
                'final_price' => 150000,
                'name' => 'Anne de Vries',
                'email' => 'anne@example.com',
                'phone' => '0612345678',
            ])
            ->where('fees_and_funds', ['booking_fee' => 2500, 'guarantee_fund' => 1000, 'emergency_fund' => 250])
        );
    }

    public function test_a_quote_without_a_request_brings_only_the_name_of_the_customer(): void
    {
        $quote = $this->quote(['customer_name' => 'Bo Jansen']);

        $this->get(route('admin.bookings.create', ['price_calculation' => $quote->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('fromQuote.name', 'Bo Jansen')
            ->where('fromQuote.email', null)
            ->where('fromQuote.phone', null)
        );
    }

    public function test_the_wizard_without_a_quote_has_the_funds_of_now(): void
    {
        $this->get(route('admin.bookings.create'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('fromQuote', null)
            ->where('fees_and_funds', ['booking_fee' => 5000, 'guarantee_fund' => 1295, 'emergency_fund' => 500])
        );
    }

    public function test_the_booking_gets_the_price_and_the_funds_of_the_quote(): void
    {
        $quote = $this->quote(['children' => 1, 'margin_amount' => 5000, 'fee_per_person' => 7500]);

        $this->post(route('admin.bookings.store'), $this->payload($quote))->assertSessionHasNoErrors();

        $booking = Booking::sole();
        $this->assertEquals(['booking_fee' => 2500, 'guarantee_fund' => 1000, 'emergency_fund' => 250], $booking->fees_and_funds);
        // 80000 / 0.85 = 94118, + 5000 margin, + 2 x 7500 fee, + 3750 fees and funds
        $this->assertSame(117868, $quote->display_price);
        $this->assertSame(117868, $booking->display_price);
        $this->assertSame(['2027-05-12', '2027-05-17'], [$booking->departure_date->toDateString(), $booking->return_date->toDateString()]);
        $this->assertSame($booking->id, $quote->refresh()->booking_id);
    }

    public function test_the_booking_keeps_a_price_the_admin_set(): void
    {
        $quote = $this->quote(['final_price' => 150000]);

        $this->post(route('admin.bookings.store'), $this->payload($quote))->assertSessionHasNoErrors();

        $booking = Booking::sole();
        $this->assertSame(150000, $booking->display_price);
        $this->assertSame($quote->calculated_price, $booking->calculated_price);
    }

    public function test_the_booking_stays_as_it_is_when_its_quote_is_deleted(): void
    {
        $quote = $this->quote(['trip_request_id' => TripRequest::factory()->create()->id]);
        $this->post(route('admin.bookings.store'), $this->payload($quote))->assertSessionHasNoErrors();
        $booking = Booking::with('costItems')->sole()->toArray();

        $this->delete(route('admin.price-calculations.destroy', $quote));

        $this->assertModelMissing($quote);
        $this->assertEquals($booking, Booking::with('costItems')->sole()->toArray());
    }

    public function test_the_request_of_the_quote_is_linked_and_converted_also_when_it_was_for_another_trip(): void
    {
        $tripRequest = TripRequest::factory()->create(['status' => TripRequestStatus::Contacted]);
        $quote = $this->quote(['trip_request_id' => $tripRequest->id]);
        $this->assertNotSame($tripRequest->trip_id, $quote->trip_id);

        $this->post(route('admin.bookings.store'), $this->payload($quote))->assertSessionHasNoErrors();

        $tripRequest->refresh();
        $this->assertSame(Booking::sole()->id, $tripRequest->booking_id);
        $this->assertSame(TripRequestStatus::Converted, $tripRequest->status);
    }

    #[DataProvider('refusals')]
    public function test_a_quote_that_cannot_become_a_booking_says_why(string $message, Closure $attributes): void
    {
        $this->withSession(['locale' => 'nl']);
        $quote = $this->quote($attributes());
        $bookings = Booking::count();

        $this->get(route('admin.price-calculations.quote.edit', $quote))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('booking.refusal', $message));
        $this->get(route('admin.bookings.create', ['price_calculation' => $quote->id]))
            ->assertRedirect(route('admin.price-calculations.quote.edit', $quote))
            ->assertSessionHas('error', $message);
        $this->post(route('admin.bookings.store'), $this->payload($quote))
            ->assertSessionHasErrors(['price_calculation_id' => $message]);

        $this->assertSame($bookings, Booking::count());
    }

    public static function refusals(): array
    {
        $booking = fn () => Booking::factory()->create()->id;
        $hasBooking = 'Van deze offerte of de bijbehorende aanvraag is al een boeking gemaakt.';
        $departureDate = 'De vertrekdatum van deze offerte is niet te boeken: die is al geweest, valt na het einde van het boekingsseizoen of is geblokkeerd bij de reis.';

        return [
            'no trip' => [
                'Deze offerte hoort niet bij een reis. Kies er een in de berekening om de offerte om te zetten naar een boeking.',
                fn () => ['trip_id' => null],
            ],
            'a group trip' => [
                'Deze offerte is voor een groepsreis. Die boek je op een vertrek, met de prijs van dat vertrek.',
                fn () => ['trip_id' => Trip::factory()->create(['format' => TripFormat::Group])->id],
            ],
            'more travelers than a booking takes' => [
                'Deze offerte is voor 7 reizigers en een boeking kan er maximaal 6 hebben.',
                fn () => ['adults' => 5, 'children' => 2],
            ],
            'a departure date in the past' => [$departureDate, fn () => ['departure_date' => '2026-12-29']],
            'a departure date after the season' => [$departureDate, function () {
                Setting::set(SettingKey::BookingSeasonEnd, '2027-05-11');

                return [];
            }],
            // A Wednesday
            'a departure date that is blocked' => [
                $departureDate,
                fn () => ['trip_id' => Trip::factory()->create(['blocked_dates' => ['weekdays' => [3], 'dates' => []]])->id],
            ],
            'a booking already' => [$hasBooking, fn () => ['booking_id' => $booking()]],
            'a request that has a booking' => [
                $hasBooking,
                fn () => ['trip_request_id' => TripRequest::factory()->create(['booking_id' => $booking()])->id],
            ],
        ];
    }

    public function test_a_quote_that_leaves_today_can_still_become_a_booking(): void
    {
        $this->assertNull($this->quote(['departure_date' => '2026-12-30'])->refusalToBook());
    }

    public function test_the_page_of_the_quote_leads_to_its_booking(): void
    {
        $quote = $this->quote();
        $page = fn () => $this->get(route('admin.price-calculations.quote.edit', $quote));

        $page()->assertInertia(fn (AssertableInertia $page) => $page->where('booking', ['id' => null, 'refusal' => null]));

        $this->post(route('admin.bookings.store'), $this->payload($quote));
        $page()->assertInertia(fn (AssertableInertia $page) => $page->where('booking.id', Booking::sole()->id));

        // A booking that was made wrong can be deleted and made again
        Booking::sole()->delete();
        $page()->assertInertia(fn (AssertableInertia $page) => $page->where('booking', ['id' => null, 'refusal' => null]));
        $this->post(route('admin.bookings.store'), $this->payload($quote))->assertSessionHasNoErrors();
        $this->assertSame(Booking::sole()->id, $quote->refresh()->booking_id);
    }

    public function test_a_calculation_without_a_quote_does_not_become_a_booking(): void
    {
        $calculation = PriceCalculation::factory()->for(Trip::factory())->create();

        $this->get(route('admin.price-calculations.quote.edit', $calculation))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('booking', null));
        $this->get(route('admin.bookings.create', ['price_calculation' => $calculation->id]))->assertNotFound();
    }
}
