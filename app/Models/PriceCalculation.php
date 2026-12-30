<?php

namespace App\Models;

use App\Models\Traits\HasFormattedDates;
use App\Models\Traits\Sortable;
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
