<?php

namespace Tests\Feature;

use App\Enums\Booking\CostCategory;
use App\Enums\Booking\PaymentStatus;
use App\Enums\Booking\Status;
use App\Enums\SettingKey;
use App\Enums\TravelerType;
use App\Events\BookingCreated;
use App\Listeners\NotifyAdminOfNewBooking;
use App\Listeners\SendBookingConfirmationEmail;
use App\Mail\AdminBookingNotificationMail;
use App\Mail\BookingConfirmationMail;
use App\Models\Booking;
use App\Models\BookingContact;
use App\Models\BookingTraveler;
use App\Models\Setting;
use App\Models\Trip;
use App\Models\User;
use App\Services\DefaultFormPdfService;
use App\Services\TermsPdfService;
use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Trip $trip;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->actingAs($this->admin);

        $this->trip = Trip::factory()->withPrices()->create();
    }

    public function test_admin_can_create_a_booking_with_travelers_and_contact()
    {
        $payload = $this->generateBookingPayload();
        $response = $this->post(route('admin.bookings.store'), $payload);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $booking = Booking::firstOrFail();

        $this->assertBookingWasCreatedCorrectly($booking, $payload);
        $this->assertTravelersWereCreatedCorrectly($booking, $payload);
        $this->assertContactWasCreatedCorrectly($booking, $payload);
        $this->assertPricesWhereSetCorrectly($booking, $payload);
    }

    public function test_booking_persists_cost_items_and_calculated_price_with_vezere_payload(): void
    {
        $payload = $this->generateBookingPayload([
            'numberOfAdults' => 2,
            'numberOfChildren' => 0,
            'cost_items' => [
                ['category' => CostCategory::Train->value, 'label' => 'TGV Parijs–Bordeaux retour', 'amount_per_person' => 40000, 'quantity' => 2],
                ['category' => CostCategory::Accommodation->value, 'label' => 'Boutiquehotel Sarlat', 'amount_per_person' => 33000, 'quantity' => 2],
                ['category' => CostCategory::Transfer->value, 'label' => 'Transfer station-hotel', 'amount_per_person' => 9000, 'quantity' => 2],
                ['category' => CostCategory::Ticket->value, 'label' => 'Toegang grottenroute', 'amount_per_person' => 3000, 'quantity' => 2],
            ],
            'margin_percentage' => 15,
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail()->load('costItems');

        $this->assertCount(4, $booking->costItems);
        $this->assertSame(170000, $booking->total_cost);
        $this->assertSame(1500, $booking->margin_basis_points);
        // 170000 / (1 - 0.15) = 200000.
        $this->assertSame(200000, $booking->calculated_price);
        $this->assertSame(200000, $booking->display_price);
    }

    public function test_a_cost_item_outside_the_margin_is_kept_on_create_and_update(): void
    {
        $item = ['category' => CostCategory::Train->value, 'label' => 'TGV retour', 'amount_per_person' => 40000, 'quantity' => 2];
        $ticket = ['category' => CostCategory::Ticket->value, 'label' => 'Museum', 'amount_per_person' => 5000, 'quantity' => 2];

        // As the wizard posts it: a boolean in form data is a string
        $this->post(route('admin.bookings.store'), $this->generateBookingPayload([
            'cost_items' => [[...$item, 'outside_margin' => '0'], [...$ticket, 'outside_margin' => '1']],
            'margin_percentage' => 20,
            'margin_amount' => null,
            'fee_per_person' => null,
        ]))->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();
        $this->assertSame([false, true], $booking->costItems->pluck('outside_margin')->all());
        // 80000 / (1 - 0.20) = 100000, + 10000 at cost.
        $this->assertSame(110000, $booking->calculated_price - $booking->fees_and_funds_total);

        $payload = $this->generateUpdatePayload($booking);
        $payload['margin_percentage'] = 20;
        $payload['margin_amount'] = $payload['fee_per_person'] = null;
        $payload['cost_items'] = [[...$item, 'outside_margin' => true], [...$ticket, 'outside_margin' => false]];
        $this->put(route('admin.bookings.update', $booking), $payload)->assertSessionHasNoErrors();

        $booking = $booking->fresh();
        $this->assertSame([true, false], $booking->costItems->pluck('outside_margin')->all());
        // 10000 / (1 - 0.20) = 12500, + 80000 at cost.
        $this->assertSame(92500, $booking->calculated_price - $booking->fees_and_funds_total);
    }

    public function test_booking_calculates_price_with_a_fixed_margin_and_fee_per_adult(): void
    {
        $payload = $this->generateBookingPayload([
            'numberOfAdults' => 2,
            'numberOfChildren' => 1,
            'cost_items' => [
                ['category' => CostCategory::Train->value, 'label' => 'TGV Parijs–Bordeaux retour', 'amount_per_person' => 40000, 'quantity' => 2],
                ['category' => CostCategory::Accommodation->value, 'label' => 'Boutiquehotel Sarlat', 'amount_per_person' => 45000, 'quantity' => 2],
            ],
            'margin_percentage' => 15,
            'margin_amount' => 30000,
            'fee_per_person' => 7500,
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail()->load('costItems');

        $this->assertSame(170000, $booking->total_cost);
        // 170000 / (1 - 0.15) = 200000, + 30000 fixed margin + 2 adults x 7500 fee = 245000.
        $this->assertSame(245000, $booking->calculated_price);
        $this->assertSame(245000, $booking->display_price);
    }

    public function test_fees_and_funds_are_added_on_top_of_the_calculated_price(): void
    {
        Setting::set(SettingKey::BookingFee, '25.00');
        Setting::set(SettingKey::GuaranteeFund, '10.00');
        Setting::set(SettingKey::EmergencyFund, '2.50');

        $payload = $this->generateBookingPayload([
            'numberOfAdults' => 2,
            'numberOfChildren' => 0,
            'cost_items' => [
                ['category' => CostCategory::Train->value, 'label' => 'TGV retour', 'amount_per_person' => 40000, 'quantity' => 2],
                ['category' => CostCategory::Accommodation->value, 'label' => 'Boutiquehotel Sarlat', 'amount_per_person' => 45000, 'quantity' => 2],
            ],
            'margin_percentage' => 35,
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();

        // MySQL reorders the keys of a JSON column, so compare per key.
        $this->assertSame(2500, $booking->fees_and_funds[SettingKey::BookingFee->value]);
        $this->assertSame(1000, $booking->fees_and_funds[SettingKey::GuaranteeFund->value]);
        $this->assertSame(250, $booking->fees_and_funds[SettingKey::EmergencyFund->value]);

        // 170000 / (1 - 0.35) = 261538, plus 3750 in fees and funds.
        $this->assertSame(265288, $booking->calculated_price);
        $this->assertSame(265288, $booking->display_price);
    }

    public function test_changing_the_fee_settings_leaves_an_existing_booking_untouched(): void
    {
        Setting::set(SettingKey::BookingFee, '25.00');

        $response = $this->post(route('admin.bookings.store'), $this->generateBookingPayload());
        $response->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();
        $priceAtBooking = $booking->calculated_price;

        Setting::set(SettingKey::BookingFee, '99.00');
        $booking->recalculatePrice();

        $booking->refresh();
        $this->assertSame(2500, $booking->fees_and_funds[SettingKey::BookingFee->value]);
        $this->assertSame($priceAtBooking, $booking->calculated_price);
    }

    public function test_margin_amount_and_fee_per_person_are_optional(): void
    {
        $payload = $this->generateBookingPayload([
            'numberOfAdults' => 2,
            'numberOfChildren' => 0,
            'margin_percentage' => 15,
            'margin_amount' => null,
            'fee_per_person' => null,
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();

        $this->assertNull($booking->margin_amount);
        $this->assertNull($booking->fee_per_person);
        // 140000 / (1 - 0.15) = 164705.88... rounded to 164706, nothing on top.
        $this->assertSame(164706, $booking->calculated_price);
    }

    public function test_updating_the_margin_amount_and_fee_to_zero_clears_them(): void
    {
        $payload = $this->generateBookingPayload([
            'numberOfAdults' => 2,
            'numberOfChildren' => 0,
            'margin_percentage' => 35,
            'margin_amount' => 50000,
            'fee_per_person' => 2500,
        ]);
        $this->post(route('admin.bookings.store'), $payload)->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();
        // 215385 + 50000 fixed margin + 2 adults x 2500 fee = 270385.
        $this->assertSame(270385, $booking->calculated_price);

        $updatePayload = $this->generateUpdatePayload($booking, [
            'margin_amount' => 0,
            'fee_per_person' => 0,
        ]);
        $this->put(route('admin.bookings.update', $booking), $updatePayload)->assertSessionHasNoErrors();

        $booking->refresh();

        $this->assertSame(0, $booking->margin_amount);
        $this->assertSame(0, $booking->fee_per_person);
        $this->assertSame(215385, $booking->calculated_price);
    }

    public function test_final_price_overrides_calculated_price(): void
    {
        $payload = $this->generateBookingPayload([
            'numberOfAdults' => 2,
            'numberOfChildren' => 0,
            'final_price' => 260000,
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();

        $this->assertSame(260000, $booking->final_price);
        $this->assertSame(260000, $booking->display_price);
    }

    public function test_booking_creation_rejects_empty_cost_items(): void
    {
        $payload = $this->generateBookingPayload(['cost_items' => []]);

        $response = $this->post(route('admin.bookings.store'), $payload);

        $response->assertSessionHasErrors('cost_items');
    }

    public function test_return_date_falls_back_to_trip_duration_when_omitted(): void
    {
        $this->trip->forceFill(['duration' => 9])->save();

        $payload = $this->generateBookingPayload([
            'departure_date' => '2030-06-01',
        ]);
        unset($payload['return_date']);

        $response = $this->post(route('admin.bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();

        $expected = Carbon::parse('2030-06-01')->addDays(9)->format('Y-m-d');
        $this->assertSame($expected, $booking->return_date->format('Y-m-d'));
    }

    public function test_return_date_is_used_when_provided(): void
    {
        $this->trip->forceFill(['duration' => 9])->save();

        $providedReturn = Carbon::parse('2030-06-01')->addDays(21);

        $payload = $this->generateBookingPayload([
            'departure_date' => '2030-06-01',
            'return_date' => $providedReturn->format('Y-m-d'),
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();

        $this->assertSame($providedReturn->format('Y-m-d'), $booking->return_date->format('Y-m-d'));
        // Proves the provided value wins over the duration-based fallback.
        $this->assertNotSame(
            Carbon::parse('2030-06-01')->addDays(9)->format('Y-m-d'),
            $booking->return_date->format('Y-m-d'),
        );
    }

    public function test_booking_is_rejected_when_return_date_is_before_departure_date(): void
    {
        $payload = $this->generateBookingPayload([
            'departure_date' => '2030-06-01',
            'return_date' => '2030-05-31',
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);

        $response->assertSessionHasErrors('return_date');
    }

    public function test_admin_can_update_the_booking_travelers_and_contact_details()
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $booking = $this->createBookingWithTravelersAndContact();
        $overrides = $this->getUpdateOverrides();

        $updatedPayload = $this->generateUpdatePayload($booking, $overrides);

        $response = $this->put(route('admin.bookings.update', $booking), $updatedPayload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $booking->refresh();

        $this->assertTravelersWereUpdatedCorrectly($booking, $updatedPayload);
        $this->assertContactWasUpdatedCorrectly($booking, $updatedPayload);
    }

    public function test_updating_a_booking_without_a_snapshot_captures_one(): void
    {
        Setting::set(SettingKey::GuaranteeFund, '12.95');

        $booking = $this->createBookingWithTravelersAndContact();
        $booking->forceFill(['fees_and_funds' => null])->saveQuietly();

        $payload = $this->generateUpdatePayload($booking);

        $response = $this->put(route('admin.bookings.update', $booking), $payload);
        $response->assertSessionHasNoErrors();

        $booking->refresh();

        $this->assertSame(1295, $booking->fees_and_funds[SettingKey::GuaranteeFund->value]);
        $this->assertSame(1295, $booking->fees_and_funds_total);
    }

    public function test_updating_a_booking_keeps_the_snapshot_it_already_has(): void
    {
        Setting::set(SettingKey::GuaranteeFund, '10.00');

        $booking = $this->createBookingWithTravelersAndContact();
        $capturedAtBooking = $booking->fees_and_funds;

        $this->assertNotNull($capturedAtBooking, 'the booking should be created with a snapshot');

        Setting::set(SettingKey::GuaranteeFund, '99.00');

        $payload = $this->generateUpdatePayload($booking);
        $this->put(route('admin.bookings.update', $booking), $payload)->assertSessionHasNoErrors();

        $booking->refresh();

        $this->assertSame($capturedAtBooking, $booking->fees_and_funds);
    }

    public function test_booking_has_unique_reference()
    {
        $booking1 = Booking::factory()->for($this->trip, 'trip')->create();
        $booking2 = Booking::factory()->for($this->trip, 'trip')->create();

        $this->assertNotNull($booking1->reference);
        $this->assertNotNull($booking2->reference);
        $this->assertNotEquals($booking1->reference, $booking2->reference);
        $this->assertMatchesRegularExpression("/^\d{4}-\d{6}$/", $booking1->reference);
    }

    public function test_booking_has_valid_uuid()
    {
        $booking = Booking::factory()->for($this->trip, 'trip')->create();

        $this->assertNotNull($booking->uuid);
        $this->assertTrue(Str::isUuid($booking->uuid));
    }

    public function test_booking_has_main_booker_relation()
    {
        $booking = Booking::factory()->for($this->trip, 'trip')->create();
        $traveler = BookingTraveler::factory()->create(['booking_id' => $booking->id]);
        $booking->update(['main_booker_id' => $traveler->id]);

        $this->assertTrue($booking->mainBooker->is($traveler));
    }

    // Main booker ordering tests

    /**
     * Every way a booking's travelers get loaded.
     *
     * Eager loading builds the relation on an empty Booking, so it must not
     * depend on attributes of the booking it is loaded for.
     *
     * @return array<string, array{0: Closure(Booking): Booking}>
     */
    public static function travelerLoaders(): array
    {
        $relations = ['travelers', 'adults', 'children'];

        return [
            'lazy access' => [fn (Booking $booking) => $booking],
            'load()' => [fn (Booking $booking) => $booking->load($relations)],
            'loadMissing()' => [fn (Booking $booking) => $booking->loadMissing($relations)],
            'with()' => [fn (Booking $booking) => Booking::with($relations)->findOrFail($booking->id)],
        ];
    }

    #[DataProvider('travelerLoaders')]
    public function test_travelers_list_the_main_booker_first(Closure $load): void
    {
        $booking = $load(Booking::findOrFail($this->createBookingWithLastAdultAsMainBooker()->id));

        $this->assertSame(['Charlie', 'Alpha', 'Bravo', 'Delta'], $booking->travelers->pluck('first_name')->all());
        $this->assertSame(['Charlie', 'Alpha', 'Bravo'], $booking->adults->pluck('first_name')->all());
        $this->assertSame(['Delta'], $booking->children->pluck('first_name')->all());
    }

    public function test_eager_loading_several_bookings_lists_each_main_booker_first(): void
    {
        $first = $this->createBookingWithLastAdultAsMainBooker();
        $second = $this->createBookingWithLastAdultAsMainBooker();

        $bookings = Booking::with(['travelers', 'adults'])->whereKey([$first->id, $second->id])->get();

        $this->assertCount(2, $bookings);

        foreach ($bookings as $booking) {
            $this->assertSame($booking->main_booker_id, $booking->travelers->first()->id);
            $this->assertSame($booking->main_booker_id, $booking->adults->first()->id);
        }
    }

    public function test_admin_booking_show_page_lists_the_main_booker_first(): void
    {
        $booking = $this->createBookingWithLastAdultAsMainBooker();

        $response = $this->get(route('admin.bookings.show', $booking))->assertOk();

        $this->assertSame(['Charlie', 'Alpha', 'Bravo'], array_column($response->inertiaProps('booking.adults'), 'first_name'));
        $this->assertSame(['Delta'], array_column($response->inertiaProps('booking.children'), 'first_name'));
    }

    public function test_admin_booking_edit_page_lists_the_main_booker_first(): void
    {
        $booking = $this->createBookingWithLastAdultAsMainBooker();

        $response = $this->get(route('admin.bookings.edit', $booking))->assertOk();

        $this->assertSame(['Charlie', 'Alpha', 'Bravo', 'Delta'], array_column($response->inertiaProps('db_booking.travelers'), 'first_name'));
        $this->assertSame(['Charlie', 'Alpha', 'Bravo'], array_column($response->inertiaProps('db_booking.adults'), 'first_name'));
    }

    public function test_booking_confirmation_mail_lists_the_main_booker_first(): void
    {
        Mail::fake();

        $booking = $this->createBookingWithLastAdultAsMainBooker();

        (new SendBookingConfirmationEmail)->handle(new BookingCreated(Booking::findOrFail($booking->id)));

        Mail::assertSent(BookingConfirmationMail::class, function (BookingConfirmationMail $mail) {
            // Anchor on the travelers heading: the greeting above it already names the main booker.
            $mail->assertSeeInOrderInHtml(['Reizigers', 'Charlie Tester', 'Alpha Tester', 'Bravo Tester', 'Delta Tester']);
            $mail->assertSeeInOrderInText(['== Reizigers ==', '1. Charlie Tester', '2. Alpha Tester', '3. Bravo Tester', '4. Delta Tester']);

            return true;
        });
    }

    public function test_admin_booking_notification_mail_lists_the_main_booker_first(): void
    {
        Mail::fake();

        $booking = $this->createBookingWithLastAdultAsMainBooker();

        (new NotifyAdminOfNewBooking)->handle(new BookingCreated(Booking::findOrFail($booking->id)));

        Mail::assertSent(AdminBookingNotificationMail::class, function (AdminBookingNotificationMail $mail) {
            // Anchor on the travelers heading: the main booker block above it already shows the name.
            $mail->assertSeeInOrderInHtml(['Reizigers', '4 personen', 'Charlie Tester', 'Alpha Tester', 'Bravo Tester', 'Delta Tester']);
            $mail->assertSeeInOrderInText(['== Reizigers ==', '1. Charlie Tester', '2. Alpha Tester', '3. Bravo Tester', '4. Delta Tester']);

            return true;
        });
    }

    // Blocked dates backend enforcement tests
    public function test_booking_is_rejected_when_departure_date_is_a_blocked_weekday(): void
    {
        $nextMonday = now()->next(Carbon::MONDAY);

        $trip = Trip::factory()->create([
            'blocked_dates' => ['dates' => [], 'weekdays' => [Carbon::MONDAY]],
        ]);

        $payload = $this->generateBookingPayload([
            'trip' => ['id' => $trip->id],
            'departure_date' => $nextMonday->format('Y-m-d'),
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);

        $response->assertSessionHasErrors('departure_date');
    }

    public function test_booking_is_rejected_when_departure_date_is_a_blocked_specific_date(): void
    {
        $blockedDate = now()->addMonth();

        $trip = Trip::factory()->create([
            'blocked_dates' => ['dates' => [$blockedDate->format('Y-m-d')], 'weekdays' => []],
        ]);

        $payload = $this->generateBookingPayload([
            'trip' => ['id' => $trip->id],
            'departure_date' => $blockedDate->format('Y-m-d'),
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);

        $response->assertSessionHasErrors('departure_date');
    }

    public function test_booking_is_rejected_when_departure_date_falls_within_a_blocked_range(): void
    {
        $rangeStart = now()->addMonth();
        $rangeEnd = now()->addMonths(2);
        $dateInRange = now()->addMonth()->addDays(7);

        $trip = Trip::factory()->create([
            'blocked_dates' => [
                'dates' => [['start' => $rangeStart->format('Y-m-d'), 'end' => $rangeEnd->format('Y-m-d')]],
                'weekdays' => [],
            ],
        ]);

        $payload = $this->generateBookingPayload([
            'trip' => ['id' => $trip->id],
            'departure_date' => $dateInRange->format('Y-m-d'),
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);

        $response->assertSessionHasErrors('departure_date');
    }

    public function test_booking_is_accepted_when_departure_date_does_not_match_any_blocked_date(): void
    {
        $trip = Trip::factory()->withPrices()->create([
            'blocked_dates' => [
                'dates' => [now()->addMonths(3)->format('Y-m-d')],
                'weekdays' => [Carbon::SUNDAY],
            ],
        ]);

        $availableDate = now()->next(Carbon::MONDAY)->addMonths(4);

        $payload = $this->generateBookingPayload([
            'trip' => ['id' => $trip->id],
            'departure_date' => $availableDate->format('Y-m-d'),
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);

        $response->assertSessionHasNoErrors();
    }

    public function test_booking_can_depart_today_but_not_in_the_past(): void
    {
        $book = fn (string $date) => $this->post(route('admin.bookings.store'), $this->generateBookingPayload(['departure_date' => $date]));

        $book(today()->format('Y-m-d'))->assertSessionHasNoErrors();
        $book(today()->subDay()->format('Y-m-d'))->assertSessionHasErrors('departure_date');
    }

    // Booking season end constraint tests

    public function test_booking_is_rejected_when_departure_date_exceeds_season_end(): void
    {
        $seasonEnd = now()->addMonths(2);
        Setting::set(SettingKey::BookingSeasonEnd, $seasonEnd->format('Y-m-d'));

        $payload = $this->generateBookingPayload([
            'departure_date' => $seasonEnd->addDay()->format('Y-m-d'),
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);

        $response->assertSessionHasErrors('departure_date');
    }

    public function test_booking_is_accepted_when_departure_date_is_on_season_end(): void
    {
        $seasonEnd = now()->addMonths(2);
        Setting::set(SettingKey::BookingSeasonEnd, $seasonEnd->format('Y-m-d'));

        $payload = $this->generateBookingPayload([
            'departure_date' => $seasonEnd->format('Y-m-d'),
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);

        $response->assertSessionHasNoErrors();
    }

    public function test_booking_is_accepted_when_departure_date_is_before_season_end(): void
    {
        Setting::set(SettingKey::BookingSeasonEnd, now()->addMonths(3)->format('Y-m-d'));

        $payload = $this->generateBookingPayload([
            'departure_date' => now()->addMonth()->format('Y-m-d'),
        ]);

        $response = $this->post(route('admin.bookings.store'), $payload);

        $response->assertSessionHasNoErrors();
    }

    // Event & Mail tests

    public function test_booking_creation_dispatches_booking_created_event(): void
    {
        Event::fake([BookingCreated::class]);

        $payload = $this->generateBookingPayload();

        $this->post(route('admin.bookings.store'), $payload);

        Event::assertDispatched(BookingCreated::class, function ($event) {
            return $event->booking instanceof Booking;
        });
    }

    public function test_booking_created_event_queues_confirmation_email(): void
    {
        Mail::fake();

        $payload = $this->generateBookingPayload();

        $this->post(route('admin.bookings.store'), $payload);

        Mail::assertSent(BookingConfirmationMail::class, function ($mail) use ($payload) {
            return $mail->hasTo($payload['contact']['email']);
        });
    }

    public function test_booking_created_event_queues_admin_notification_email(): void
    {
        Mail::fake();

        $payload = $this->generateBookingPayload();

        $this->post(route('admin.bookings.store'), $payload);

        $adminAddress = config('booking.mail');

        Mail::assertSent(AdminBookingNotificationMail::class, function ($mail) use ($adminAddress) {
            return $mail->hasTo($adminAddress);
        });
    }

    public function test_booking_confirmation_mail_has_terms_and_default_form_pdf_attachments(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('defaultforms/'.DefaultFormPdfService::FILENAME, '%PDF-1.7');

        $booking = Booking::factory()->for($this->trip, 'trip')->withTravelers(adults: 1)->create();

        $mail = new BookingConfirmationMail($booking);
        $attachments = $mail->attachments();

        $this->assertCount(2, $attachments);
        $this->assertSame(TermsPdfService::FILENAME, $attachments[0]->as);
        $this->assertSame(DefaultFormPdfService::FILENAME, $attachments[1]->as);
    }

    public function test_booking_confirmation_mail_skips_default_form_when_file_is_missing(): void
    {
        Storage::fake('local');

        $booking = Booking::factory()->for($this->trip, 'trip')->withTravelers(adults: 1)->create();

        $attachments = (new BookingConfirmationMail($booking))->attachments();

        $this->assertCount(1, $attachments);
        $this->assertSame(TermsPdfService::FILENAME, $attachments[0]->as);
    }

    // Helper Methods

    /**
     * A booking with adults Alpha, Bravo and Charlie and child Delta, created
     * in that order, where Charlie is the main booker. The main booker's id is
     * therefore not the lowest traveler id, so id order alone cannot put
     * Charlie first.
     */
    private function createBookingWithLastAdultAsMainBooker(): Booking
    {
        $booking = Booking::factory()->for($this->trip, 'trip')->create();

        $adults = collect(['Alpha', 'Bravo', 'Charlie'])
            ->map(fn (string $name) => BookingTraveler::factory()->adult()->create([
                'booking_id' => $booking->id,
                'first_name' => $name,
                'last_name' => 'Tester',
            ]));

        BookingTraveler::factory()->child()->create([
            'booking_id' => $booking->id,
            'first_name' => 'Delta',
            'last_name' => 'Tester',
        ]);

        $mainBooker = $adults->last();

        $booking->update(['main_booker_id' => $mainBooker->id]);

        BookingContact::factory()->create([
            'booking_id' => $booking->id,
            'name' => $mainBooker->full_name,
        ]);

        return $booking;
    }

    private function getUpdateOverrides(): array
    {
        return [
            'contact' => [
                'street' => fake()->streetName(),
                'email' => fake()->safeEmail(),
                'postal_code' => fake()->postcode(),
            ],
            'travelers' => [
                'adults' => [
                    [
                        'first_name' => fake()->firstName(),
                        'last_name' => fake()->lastName(),
                        'birthdate' => $this->generateBirthdate(TravelerType::Adult),
                        'nationality' => fake()->country(),
                    ],
                ],
                'children' => [
                    [
                        'first_name' => fake()->firstName(),
                        'last_name' => fake()->lastName(),
                        'birthdate' => $this->generateBirthdate(TravelerType::Child),
                        'nationality' => fake()->country(),
                    ],
                ],
            ],
        ];
    }

    private function generateBookingPayload(array $overrides = []): array
    {
        $numberOfAdults = $overrides['numberOfAdults'] ?? fake()->numberBetween(1, 4);
        $numberOfChildren = $overrides['numberOfChildren'] ?? fake()->numberBetween(0, 2);
        $departureDate = $overrides['departure_date'] ?? fake()->dateTimeBetween('now', '+1 year')->format('Y-m-d');

        return array_merge([
            'trip' => ['id' => $this->trip->id],
            'has_accepted_conditions' => true,
            'has_confirmed' => true,
            'departure_date' => Carbon::parse($departureDate)->format('Y-m-d'),
            'return_date' => $overrides['return_date']
                ?? Carbon::parse($departureDate)->addDays(7)->format('Y-m-d'),
            'travelers' => [
                'adults' => $this->generateTravelers($numberOfAdults, TravelerType::Adult),
                'children' => $this->generateTravelers($numberOfChildren, TravelerType::Child),
            ],
            'main_booker' => 0,
            'contact' => $this->generateContactData(),
            'cost_items' => $this->defaultCostItems(),
            'margin_percentage' => 35,
        ], $overrides);
    }

    private function defaultCostItems(): array
    {
        return [
            ['category' => CostCategory::Train->value, 'label' => 'Trein heen en terug', 'amount_per_person' => 40000, 'quantity' => 2],
            ['category' => CostCategory::Accommodation->value, 'label' => 'Hotel', 'amount_per_person' => 30000, 'quantity' => 2],
        ];
    }

    private function generateTravelers(int $count, TravelerType $type): array
    {
        return BookingTraveler::factory()
            ->count($count)
            ->{$type->value}()
            ->make()
            ->map(fn ($t) => [
                ...$t->only(['first_name', 'last_name', 'nationality']),
                'full_name' => $t->full_name,
                'birthdate' => Carbon::parse($t->birthdate)->format('d-m-Y'),
            ])
            ->all();
    }

    private function generateBirthdate(TravelerType $type): string
    {
        return match ($type) {
            TravelerType::Adult => fake()->dateTimeBetween('-80 years', '-18 years')->format('d-m-Y'),
            TravelerType::Child => fake()->dateTimeBetween('-12 years', 'now')->format('d-m-Y'),
            default => fake()->dateTimeBetween('-80 years', 'now')->format('d-m-Y'),
        };
    }

    private function generateContactData(): array
    {
        return BookingContact::factory()->make()->toArray();
    }

    private function createBookingWithTravelersAndContact(): Booking
    {
        $payload = $this->generateBookingPayload([
            'numberOfAdults' => 2,
            'numberOfChildren' => 1,
        ]);
        $this->post(route('admin.bookings.store'), $payload);

        return Booking::firstOrFail();
    }

    // Assertion Methods

    private function assertBookingWasCreatedCorrectly(Booking $booking, array $payload): void
    {
        $this->assertEquals($payload['trip']['id'], $booking->trip_id);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'departure_date' => $payload['departure_date'],
            'has_confirmed' => 1,
            'has_accepted_conditions' => 1,
        ]);
    }

    private function assertTravelersWereCreatedCorrectly(Booking $booking, array $payload): void
    {
        $allTravelers = Arr::flatten($payload['travelers'], 1);

        foreach ($allTravelers as $traveler) {
            $this->assertDatabaseHas('booking_travelers', [
                'booking_id' => $booking->id,
                'first_name' => $traveler['first_name'],
                'last_name' => $traveler['last_name'],
                'birthdate' => Carbon::createFromFormat('d-m-Y', $traveler['birthdate'])->format('Y-m-d'),
                'nationality' => $traveler['nationality'],
            ]);
        }

        $this->assertCount(count($allTravelers), $booking->travelers);
    }

    private function assertTravelersWereUpdatedCorrectly(Booking $booking, array $payload): void
    {
        $this->assertTravelersWereCreatedCorrectly($booking, $payload);
    }

    private function assertContactWasCreatedCorrectly(Booking $booking, array $payload): void
    {
        $this->assertDatabaseHas('booking_contacts', [
            'booking_id' => $booking->id,
            'street' => $payload['contact']['street'],
            'house_number' => $payload['contact']['house_number'],
            'postal_code' => $payload['contact']['postal_code'],
            'city' => $payload['contact']['city'],
            'email' => $payload['contact']['email'],
            'phone' => $payload['contact']['phone'],
        ]);
    }

    private function assertContactWasUpdatedCorrectly(Booking $booking, array $payload): void
    {
        $this->assertContactWasCreatedCorrectly($booking, $payload);
    }

    private function assertPricesWhereSetCorrectly(Booking $booking, array $payload): void
    {
        $booking->load('costItems');

        $this->assertCount(count($payload['cost_items']), $booking->costItems);

        $expectedTotalCost = collect($payload['cost_items'])
            ->sum(fn (array $item) => $item['amount_per_person'] * $item['quantity']);

        $this->assertSame($expectedTotalCost, $booking->total_cost);
        $this->assertSame(
            (int) round((float) $payload['margin_percentage'] * 100),
            $booking->margin_basis_points,
        );

        $margin = $booking->margin_basis_points / 10000;
        $expectedCalculated = (int) round($expectedTotalCost / (1 - $margin));

        $this->assertSame($expectedCalculated, $booking->calculated_price);
    }

    private function generateUpdatePayload(Booking $booking, array $overrides = []): array
    {
        $booking->load('travelers', 'contact');

        $travelers = $booking->travelers->groupBy(fn ($t) => $t->type->value)
            ->map(fn ($group) => $group->map(fn ($t) => [
                'id' => $t->id,
                'first_name' => $t->first_name,
                'last_name' => $t->last_name,
                'birthdate' => $t->birthdate->format('d-m-Y'),
                'nationality' => $t->nationality,
            ])->values()->all())
            ->all();

        $payload = [
            'trip' => ['id' => $booking->trip_id],
            'status' => Status::New->value,
            'payment_status' => PaymentStatus::Pending->value,
            'return_date' => $booking->departure_date->addDays(7),
            'travelers' => [
                'adults' => $travelers['adult'] ?? [],
                'children' => $travelers['child'] ?? [],
            ],
            'main_booker' => $booking->main_booker_id ?? 0,
            'contact' => $booking->contact->only([
                'street',
                'house_number',
                'addition',
                'postal_code',
                'city',
                'email',
                'phone',
            ]),
            'cost_items' => $this->defaultCostItems(),
            'margin_percentage' => 35,
        ];

        return array_replace_recursive($payload, $overrides);
    }
}
