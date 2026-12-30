<?php

namespace App\Models;

use App\Enums\SettingKey;
use App\Enums\Trip\TripFormat;
use App\Models\Traits\HasFormattedDates;
use App\Models\Traits\Sortable;
use App\Services\Validation\BlockedDateValidator;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A saved calculation of the price calculator, priced like a booking but without one. Amounts are in cents.
 * The quote made from it adds what the customer gets to read besides the price.
 *
 * @property array<int, array{category: string, label: string, amount_per_person: int, quantity: int, outside_margin: bool, has_own_quantity: bool}> $cost_items
 * @property array<string, int> $fees_and_funds
 * @property-read int $display_price
 * @property-read int $price_per_person
 * @property-read string $updated_at_formatted
 * @property Trip|null $trip
 * @property TripRequest|null $tripRequest
 * @property Booking|null $booking
 */
class PriceCalculation extends Model
{
    use HasFactory, HasFormattedDates, Sortable;

    protected $perPage = 15;

    protected array $formattedDates = [
        'created_at' => ['format' => 'DD-MM-YYYY'],
        'updated_at' => ['format' => 'DD-MM-YYYY'],
    ];

    protected $fillable = [
        'title',
        'trip_id',
        'trip_request_id',
        'adults',
        'children',
        'cost_items',
        'margin_basis_points',
        'margin_amount',
        'fee_per_person',
        'fees_and_funds',
        'final_price',
        'eu_percentage',
        'customer_name',
        'trip_name',
        'departure_date',
        'return_date',
        'inclusions',
        'valid_until',
        'booking_id',
    ];

    protected $casts = [
        'adults' => 'integer',
        'children' => 'integer',
        'cost_items' => 'array',
        'margin_basis_points' => 'integer',
        'margin_amount' => 'integer',
        'fee_per_person' => 'integer',
        'fees_and_funds' => 'array',
        'calculated_price' => 'integer',
        'final_price' => 'integer',
        'eu_percentage' => 'float',
        'departure_date' => 'date',
        'return_date' => 'date',
        'valid_until' => 'date',
    ];

    protected $appends = [
        'created_at_formatted',
        'updated_at_formatted',
    ];

    protected array $searchable = ['title'];

    protected array $searchableRelations = ['trip.name', 'tripRequest.name'];

    protected array $sortable = ['title', 'trip', 'updated_at'];

    protected array $sortableBelongsTo = [
        'trip' => [
            'table' => 'trips',
            'foreign_key' => 'trip_id',
            'column' => 'name',
        ],
    ];

    protected array $defaultSort = [
        'column' => 'updated_at',
        'direction' => 'desc',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $calculation) {
            $calculation->calculated_price = $calculation->computeCalculatedPrice();
        });
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function tripRequest(): BelongsTo
    {
        return $this->belongsTo(TripRequest::class);
    }

    /**
     * The booking made from the quote.
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * The booking the customer has already: the one made from the quote, or else that of its request.
     */
    public function existingBooking(): ?Booking
    {
        return $this->booking ?? $this->tripRequest?->booking;
    }

    /**
     * Why no booking can be made from the quote, as a message for the admin, or null when one can.
     */
    public function refusalToBook(): ?string
    {
        $travelers = $this->adults + $this->children;

        return match (true) {
            $this->existingBooking() !== null => __('price_calculation.booking_refusal.has_booking'),
            $this->trip === null => __('price_calculation.booking_refusal.no_trip'),
            // Sold at the price of a departure, not at one built from costs and margins
            $this->trip->format === TripFormat::Group => __('price_calculation.booking_refusal.group_trip'),
            $travelers > Booking::MAX_TRAVELERS => __('price_calculation.booking_refusal.too_many_travelers', [
                'max' => Booking::MAX_TRAVELERS,
                'travelers' => $travelers,
            ]),
            ! $this->leavesOnBookableDate() => __('price_calculation.booking_refusal.departure_date'),
            default => null,
        };
    }

    /**
     * Whether a booking of the trip can leave on the date of the quote, by the rules of CreateBookingRequest.
     */
    private function leavesOnBookableDate(): bool
    {
        $seasonEnd = Setting::get(SettingKey::BookingSeasonEnd);

        return $this->departure_date?->gte(today())
            && ($seasonEnd === null || $this->departure_date->lte($seasonEnd))
            && ! (new BlockedDateValidator)->isBlocked($this->trip, $this->departure_date);
    }

    /**
     * The price a booking with the same costs and margins gets, so the formula stays in one place.
     */
    private function computeCalculatedPrice(): int
    {
        $booking = new Booking([
            'total_adults' => $this->adults,
            'margin_basis_points' => $this->margin_basis_points,
            'margin_amount' => $this->margin_amount,
            'fee_per_person' => $this->fee_per_person,
            'fees_and_funds' => $this->fees_and_funds,
        ]);

        $booking->setRelation('costItems', collect($this->cost_items)->map(fn (array $item) => new BookingCostItem($item)));

        return $booking->computeCalculatedPrice();
    }

    /**
     * The sales price in cents: the price the admin set, else the calculated one.
     */
    protected function displayPrice(): Attribute
    {
        return Attribute::get(fn () => $this->final_price ?? $this->calculated_price);
    }

    /**
     * The sales price in cents, divided over all travelers alike.
     */
    protected function pricePerPerson(): Attribute
    {
        return Attribute::get(fn () => (int) round($this->display_price / ($this->adults + $this->children)));
    }

    protected function createdAtFormatted(): Attribute
    {
        return Attribute::get(fn () => $this->getFormattedDate('created_at'));
    }

    protected function updatedAtFormatted(): Attribute
    {
        return Attribute::get(fn () => $this->getFormattedDate('updated_at'));
    }
}
