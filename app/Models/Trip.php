<?php

namespace App\Models;

use App\Enums\Booking\Status as BookingStatus;
use App\Enums\Transport;
use App\Enums\Trip\FitKind;
use App\Enums\Trip\HeroFocus;
use App\Enums\Trip\HighlightCategory;
use App\Enums\Trip\ItineraryType;
use App\Enums\Trip\KeyFactIcon;
use App\Enums\Trip\PracticalInfo;
use App\Enums\Trip\TripFormat;
use App\Enums\Trip\TripType;
use App\Models\Traits\HasFormattedDates;
use App\Models\Traits\KeepsOldSlugs;
use App\Models\Traits\ManagesImages;
use App\Models\Traits\Sortable;
use App\Services\DepartureListing;
use App\Services\OgImageService;
use App\Support\MoneyHelper;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * @property string $name
 * @property string $og_image_url
 * @property \Illuminate\Support\Collection $image_paths
 * @property string $destinations_formatted
 * @property Image|null $heroImage
 * @property HeroFocus|null $hero_focus
 * @property \Illuminate\Database\Eloquent\Collection<int, Itinerary> $itineraries
 * @property \Illuminate\Database\Eloquent\Collection<int, Faq> $faqs
 * @property \Illuminate\Database\Eloquent\Collection<int, TripFitPoint> $fitPoints
 * @property \Illuminate\Database\Eloquent\Collection<int, TripTip> $tips
 * @property \Illuminate\Database\Eloquent\Collection<int, TripTimetableRow> $timetableRows
 * @property \Illuminate\Database\Eloquent\Collection<int, SleepingOption> $sleepingOptions
 * @property \Illuminate\Support\Collection<int, TripFitPoint> $fitting_points
 * @property \Illuminate\Support\Collection<int, TripFitPoint> $less_fitting_points
 * @property array<int, array{value: string, label: string}> $transport_formatted
 * @property string|null $duration_range
 * @property bool|null $has_night_train
 * @property TripType $type
 * @property TripFormat $format
 */
class Trip extends Model
{
    use HasFactory,
        HasFormattedDates,
        KeepsOldSlugs,
        ManagesImages,
        SoftDeletes,
        Sortable;

    public const MAX_KEY_FACTS = 6;

    public const MAX_KEY_FACT_LABEL_LENGTH = 20;

    public const MAX_KEY_FACT_VALUE_LENGTH = 80;

    public const MAX_HIGHLIGHTS_TITLE_LENGTH = 80;

    public const MAX_PLAN_INTRO_LENGTH = 160;

    protected $perPage = 10;

    protected array $formattedDates = [
        'published_at' => ['format' => 'dddd LL'],
    ];

    protected $fillable = [
        'name',
        'slug',
        'subtitle',
        'description',
        'journey_section',
        'section_images',
        'hero_focus',
        'type',
        'format',
        'transport',
        'featured',
        'published_at',
        'highlights_title',
        'plan_intro',
        'highlights',
        'show_fit_points',
        'key_facts',
        'practical_info',
        'about_title',
        'timetable_disclaimer',
        'route_exceptions',
        'blocked_dates',
        'min_advance_days',
        'meta_title',
        'meta_description',
    ];

    protected $appends = [
        'image_paths',
        'price_formatted',
        'is_expected',
        'destinations_formatted',
        'published_at_formatted',
        'og_image_url',
        'transport_formatted',
        'duration_range',
    ];

    protected $casts = [
        'transport' => 'array',
        'highlights' => 'array',
        'key_facts' => 'array',
        'practical_info' => 'array',
        'blocked_dates' => 'array',
        'min_advance_days' => 'integer',
        'published_at' => 'date',
        'featured' => 'boolean',
        'show_fit_points' => 'boolean',
        'type' => TripType::class,
        'format' => TripFormat::class,
        // Null keeps the hero image centred
        'hero_focus' => HeroFocus::class,
    ];

    protected $attributes = [
        'format' => TripFormat::Individual->value,
    ];

    // Sortable properties
    protected $searchable = ['name'];

    protected $searchableRelations = ['destinations.name'];

    protected $sortable = [
        'id',
        'name',
        'duration',
        'published_at',
        'destinations',
    ];

    protected $sortableBelongsToMany = [
        'destinations' => [
            'relation' => 'destinations',
            'column' => 'name',
            'pivot_table' => 'destination_trip',
            'pivot_foreign_key' => 'trip_id',
            'pivot_related_key' => 'destination_id',
        ],
    ];

    protected static function booted(): void
    {
        parent::boot();

        $clearNavCache = fn () => \Illuminate\Support\Facades\Cache::forget(config('cache.keys.nav_countries'));
        static::saved($clearNavCache);
        static::deleted($clearNavCache);
        static::restored($clearNavCache);

        static::deleting(function ($trip) {
            $trip->images()->delete();
            $trip->heroImage()->delete();
            $trip->itineraries()->delete();
            $trip->items()->delete();
        });

        static::restoring(function ($trip) {
            $trip->images()->withTrashed()->restore();
            $trip->heroImage()->withTrashed()->restore();
            $trip->itineraries()->withTrashed()->restore();
        });
    }

    public function destinations(): BelongsToMany
    {
        return $this->belongsToMany(Destination::class)->withTimestamps();
    }

    /**
     * @return HasMany<TripItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TripItem::class);
    }

    /**
     * Scope a query to only include featured trips.
     */
    #[Scope]
    protected function featured(Builder $query): void
    {
        $query->where('featured', true);
    }

    /**
     * Scope a query to only include published trips.
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('published_at', '<=', today());
    }

    /**
     * Scope a query to add whether the trip has a night train item in its itinerary, as has_night_train, which
     * travel_mode is derived from.
     */
    #[Scope]
    protected function withTravelMode(Builder $query): void
    {
        $query->withExists(self::nightTrainExists());
    }

    /**
     * Add has_night_train to a trip that is already loaded, as the withTravelMode() scope does on a query.
     */
    public function loadTravelMode(): static
    {
        return $this->loadExists(self::nightTrainExists());
    }

    /**
     * Whether the trip has a night train item in its itinerary, as has_night_train: what travel_mode is derived from.
     *
     * @return array<string, \Closure>
     */
    private static function nightTrainExists(): array
    {
        return [
            'itineraries as has_night_train' => fn (Builder $itineraries) => $itineraries->where('type', ItineraryType::NightTrain),
        ];
    }

    protected function publishedAtFormatted(): Attribute
    {
        return Attribute::get(fn () => $this->getFormattedDate('published_at'));
    }

    /**
     * Get a formatted, comma-separated list of destination names.
     *
     * Multiple destinations are joined with commas and an ampersand before the last item.
     * Example: "Netherlands, Belgium & Germany"
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<string, never>
     */
    public function destinationsFormatted(): Attribute
    {
        return Attribute::get(function () {
            /** @var \Illuminate\Database\Eloquent\Collection<int, Destination> $destinations */
            $destinations = $this->destinations;
            $names = $destinations->map(fn (Destination $d) => $d->region ? $d->region.', '.$d->name : $d->name);

            return match ($names->count()) {
                0 => '',
                1 => $names->first(),
                default => $names->slice(0, -1)->implode(', ').' & '.$names->last()
            };
        });
    }

    public function itineraries(): HasMany
    {
        return $this->hasMany(Itinerary::class)->orderBy('order');
    }

    /**
     * The frequently asked questions of the trip, in the order set in the admin.
     *
     * @return HasMany<Faq, $this>
     */
    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class)->orderBy('order');
    }

    /**
     * The points of the "past deze reis bij je" block, of both kinds, in the order set in the admin.
     *
     * @return HasMany<TripFitPoint, $this>
     */
    public function fitPoints(): HasMany
    {
        return $this->hasMany(TripFitPoint::class)->orderBy('order');
    }

    /**
     * The tips of the "over deze reis" section, in their order.
     *
     * @return HasMany<TripTip, $this>
     */
    public function tips(): HasMany
    {
        return $this->hasMany(TripTip::class)->orderBy('order');
    }

    /**
     * The rows of the timetable, both directions, each in its order.
     *
     * @return HasMany<TripTimetableRow, $this>
     */
    public function timetableRows(): HasMany
    {
        return $this->hasMany(TripTimetableRow::class)->orderBy('order');
    }

    /**
     * The ways to sleep in the night train this trip offers, in the order of the trip.
     *
     * @return BelongsToMany<SleepingOption, $this>
     */
    public function sleepingOptions(): BelongsToMany
    {
        return $this->belongsToMany(SleepingOption::class)->withPivot('order')->orderByPivot('order');
    }

    /**
     * The points that fit the traveller, in their order.
     */
    protected function fittingPoints(): Attribute
    {
        return Attribute::get(fn () => $this->fitPointsOfKind(FitKind::Fits));
    }

    /**
     * The points that fit the traveller less well, in their order.
     */
    protected function lessFittingPoints(): Attribute
    {
        return Attribute::get(fn () => $this->fitPointsOfKind(FitKind::DoesNotFit));
    }

    /**
     * @return \Illuminate\Support\Collection<int, TripFitPoint>
     */
    private function fitPointsOfKind(FitKind $kind): \Illuminate\Support\Collection
    {
        return $this->fitPoints->filter(fn (TripFitPoint $point) => $point->kind === $kind)->values()->toBase();
    }

    /**
     * @return HasMany<Testimonial, $this>
     */
    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    /**
     * The stories that go with this trip.
     *
     * @return BelongsToMany<BlogPost, $this>
     */
    public function blogPosts(): BelongsToMany
    {
        return $this->belongsToMany(BlogPost::class);
    }

    /**
     * The number of days of the trip: up to the last day of its itinerary, without the optional days a traveler can
     * add, wherever they fall in the itinerary. max_duration is the number with the optional days, up to the last day
     * of the itinerary.
     */
    public function recalculateDuration(): void
    {
        $days = $this->itineraries()
            ->selectRaw('MAX(COALESCE(day_to, day_from)) as max_day')
            ->selectRaw('SUM(CASE WHEN type = ? THEN COALESCE(day_to, day_from) - day_from + 1 ELSE 0 END) as optional_days', [ItineraryType::Optional->value])
            ->toBase()
            ->first();

        $maxDay = (int) $days?->max_day;
        $optionalDays = (int) $days?->optional_days;

        $this->duration = max(0, $maxDay - $optionalDays);
        $this->max_duration = $maxDay;
        $this->saveQuietly();
    }

    public function prices(): HasMany
    {
        return $this->hasMany(TripPrice::class);
    }

    /**
     * Get the lowest price per person in cents: across all price rows for an individual trip, across the departures
     * a visitor can still join for a group trip.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<float|null, never>
     */
    protected function startingFromPrice(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->format === TripFormat::Group
                ? $this->startingFromDeparturePrice()
                : $this->prices->min('base_price_pp')
        );
    }

    /**
     * The lowest price per person of the departures a visitor can still request. A departure without a price of its own
     * counts with the price of the trip for its day of departure. Full departures are left out, so the price is one
     * a visitor can still get; when every departure is full, the lowest of those is shown.
     */
    private function startingFromDeparturePrice(): ?int
    {
        $available = [];
        $full = [];

        foreach ($this->requestableDepartures() as $departure) {
            $price = $departure->price_per_person ?? $this->priceRowOn($departure->departs_on)?->base_price_pp;

            if ($price === null) {
                continue;
            }

            if ($departure->isFull()) {
                $full[] = (int) $price;
            } else {
                $available[] = (int) $price;
            }
        }

        return match (true) {
            $available !== [] => min($available),
            $full !== [] => min($full),
            default => null,
        };
    }

    /**
     * The price row of the trip that is valid on a day, from the loaded price rows: when several are, the one that
     * starts the latest. PriceCalculatorService uses it when the price rows are loaded, and otherwise runs the same
     * selection as a query.
     */
    public function priceRowOn(CarbonInterface $date): ?TripPrice
    {
        $match = null;

        /** @var TripPrice $price */
        foreach ($this->prices as $price) {
            $isValid = $price->valid_from->lte($date) && $price->valid_until->gte($date);

            if ($isValid && ($match === null || $price->valid_from->gt($match->valid_from))) {
                $match = $price;
            }
        }

        return $match;
    }

    /**
     * Get the formatted starting price for display purposes.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<string, never>
     */
    protected function priceFormatted(): Attribute
    {
        return Attribute::make(
            get: fn () => empty($this->starting_from_price)
                ? null
                : number_format((float) $this->starting_from_price / MoneyHelper::CENTS_PER_UNIT, 0, ',', '.')
        );
    }

    /**
     * The duration for display: the number of days, or from the days without to the days with the optional days, as
     * "5-7". Null without days: a trip without itinerary has duration 0 (or null before its first), and the pages then
     * leave the duration out, as they did before.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<string|null, never>
     */
    protected function durationRange(): Attribute
    {
        return Attribute::make(
            get: fn () => match (true) {
                ! $this->duration => null,
                $this->max_duration > $this->duration => "{$this->duration}-{$this->max_duration}",
                default => (string) $this->duration,
            }
        );
    }

    /**
     * Whether this trip has no prices set yet and should be shown as "expected".
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<bool, never>
     */
    protected function isExpected(): Attribute
    {
        return Attribute::make(
            get: fn () => empty($this->starting_from_price)
        );
    }

    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable')->where('is_primary', false)->orderBy('order');
    }

    public function heroImage(): MorphOne
    {
        return $this->morphOne(Image::class, 'imageable')->where('is_primary', true);
    }

    /**
     * Get a collection of image paths associated with this trip.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<\Illuminate\Support\Collection, never>
     */
    public function imagePaths(): Attribute
    {
        return Attribute::get(fn () => $this->images->pluck('path'));
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Whether the format can no longer change, because the trip is in use in the current one.
     *
     * An individual trip is locked while it has bookings that still have to depart: they hold a date of their own,
     * which a group trip does not have. Canceled bookings and bookings that have departed stay as they are.
     * A group trip is locked while it has departures, which an individual trip does not have.
     */
    public function hasLockedFormat(): bool
    {
        return match ($this->format) {
            TripFormat::Individual => $this->bookings()
                ->where('status', '!=', BookingStatus::Canceled)
                ->whereDate('departure_date', '>=', today())
                ->exists(),
            TripFormat::Group => $this->departures()->exists(),
        };
    }

    /**
     * The fixed departures of a group trip, the first to depart first.
     *
     * @return HasMany<Departure, $this>
     */
    public function departures(): HasMany
    {
        return $this->hasMany(Departure::class)->orderBy('departs_on');
    }

    /**
     * The departures the public site shows, with their participant counts: not cancelled and still to leave.
     *
     * @return HasMany<Departure, $this>
     */
    public function visibleDepartures(): HasMany
    {
        return $this->departures()->visibleToVisitors()->withParticipantCounts();
    }

    /**
     * The departures a visitor can still request a place on: the visible ones that leave no sooner than the trip's
     * minimum number of days in advance.
     *
     * @return \Illuminate\Support\Collection<int, Departure>
     */
    public function requestableDepartures(): \Illuminate\Support\Collection
    {
        $requestable = [];

        /** @var Departure $departure */
        foreach ($this->visibleDepartures as $departure) {
            if ($departure->acceptsRequests($this->min_advance_days)) {
                $requestable[] = $departure;
            }
        }

        return collect($requestable);
    }

    /**
     * Scope a query to load what the starting price of a trip is made of, so a list of trips does not run a query
     * per trip for it.
     */
    #[Scope]
    protected function withStartingPrice(Builder $query): void
    {
        $query->with(['prices', 'visibleDepartures']);
    }

    public function tripRequests(): HasMany
    {
        return $this->hasMany(TripRequest::class);
    }

    /**
     * Get the Open Graph image URL: the hero image derivative, or the default image.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<string, never>
     */
    public function ogImageUrl(): Attribute
    {
        return Attribute::get(
            fn () => app(OgImageService::class)->forImage($this->heroImage, $this->name)->url
        );
    }

    /**
     * Get the description as plain text, with all rich text markup removed.
     *
     * A space is injected before every tag so block elements do not glue the
     * surrounding words together once the tags are stripped.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<string, never>
     */
    protected function descriptionPlain(): Attribute
    {
        return Attribute::get(
            fn () => Str::squish(
                strip_tags(str_replace('<', ' <', html_entity_decode((string) $this->description)))
            )
        );
    }

    /**
     * Get the meta_description property or fallback to substring of $trip->description.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<string, never>
     */
    protected function metaDescription(): Attribute
    {
        return Attribute::get(
            fn (?string $value) => $value ?? Str::substr(
                $this->description_plain,
                0,
                config(
                    'seo.meta_description_max_length'
                )
            )
        );
    }

    /**
     * Get the meta_title property or fallback to substring of $trip->name.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<string, never>
     */
    protected function metaTitle(): Attribute
    {
        return Attribute::get(
            fn (?string $value) => $value ?? Str::substr(
                $this->name ?? '',
                0,
                config(
                    'seo.meta_title_max_length'
                )
            )
        );
    }

    /**
     * Get transport modes with translated labels.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<array, never>
     */
    public function transportFormatted(): Attribute
    {
        return Attribute::get(
            fn () => collect($this->transport ?? [])
                ->map(fn (string $value) => [
                    'value' => $value,
                    'label' => Transport::from($value)->label(),
                ])
                ->toArray()
        );
    }

    /**
     * Get how the trip travels, as shown on the trip cards: by night train when its itinerary has a night train item,
     * otherwise by day train, with value 'night_train' or 'day_train'. Needs the withTravelMode() scope on the query,
     * or loadTravelMode() on a loaded trip.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<array{value: string, label: string}, never>
     */
    protected function travelMode(): Attribute
    {
        return Attribute::get(function () {
            $mode = $this->has_night_train ? 'night_train' : 'day_train';

            return ['value' => $mode, 'label' => (string) __("trip.travel_mode.{$mode}")];
        });
    }

    /**
     * The trip type ready for the public pages: value, label and a one-sentence description.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<array{value: string, label: string, description: string}, never>
     */
    protected function typeDisplay(): Attribute
    {
        return Attribute::get(fn () => $this->type->toDisplay());
    }

    /**
     * The trip format ready for the public pages like type_display, or null when the format is not pointed out to
     * visitors (see TripFormat::isShownToVisitors()).
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<array{value: string, label: string, description: string}|null, never>
     */
    protected function formatDisplay(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->format->isShownToVisitors() ? $this->format->toDisplay() : null
        );
    }

    /**
     * Get the trip highlights, stored as a list of ['title' => ..., 'description' => ..., 'category' => ...]
     *
     * The category is cast to a HighlightCategory; highlights stored before categories existed, or with a category
     * that no longer exists, get none. An own label stored while highlights had one is dropped.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<array<int, array{title: string, description: string|null, category: HighlightCategory|null}>|null, mixed>
     */
    protected function highlights(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : collect(json_decode($value, true) ?? [])
                ->map(fn (array $highlight) => [
                    'title' => $highlight['title'],
                    'description' => $highlight['description'] ?? null,
                    'category' => HighlightCategory::tryFrom((string) ($highlight['category'] ?? '')),
                ])
                ->all(),
            set: fn ($value) => json_encode(
                collect(is_array($value) ? $value : [])
                    ->map(fn ($highlight) => [
                        'title' => trim((string) ($highlight['title'] ?? '')),
                        'description' => trim((string) ($highlight['description'] ?? '')) ?: null,
                        'category' => ($highlight['category'] ?? null) instanceof HighlightCategory
                            ? $highlight['category']->value
                            : HighlightCategory::tryFrom((string) ($highlight['category'] ?? ''))?->value,
                    ])
                    ->filter(fn (array $highlight) => $highlight['title'] !== '')
                    ->values()
                    ->all()
            )
        );
    }

    /**
     * Get the key facts, stored as an ordered list of ['label' => ..., 'value' => ..., 'icon' => ...]
     *
     * Entries without a label and a value are dropped on write, a missing icon falls back to the default icon.
     * A trip without key facts yields an empty list.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<array<int, array{label: string, value: string, icon: string}>, mixed>
     */
    protected function keyFacts(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => json_decode($value ?? '[]', true) ?? [],
            set: fn ($value) => json_encode(
                collect(is_array($value) ? $value : [])
                    ->map(fn ($fact) => [
                        'label' => trim((string) ($fact['label'] ?? '')),
                        'value' => trim((string) ($fact['value'] ?? '')),
                        'icon' => KeyFactIcon::tryFrom((string) ($fact['icon'] ?? ''))->value ?? KeyFactIcon::default()->value,
                    ])
                    ->filter(fn (array $fact) => $fact['label'] !== '' || $fact['value'] !== '')
                    ->values()
                    ->all()
            )
        );
    }

    /**
     * Get the photos shown next to the description sections, stored as ['section key' => image id]
     *
     * Sections without a photo are dropped on write. Stored as an object, so a numeric section key stays a key.
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<array<string, int>, mixed>
     */
    protected function sectionImages(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => json_decode($value ?? '{}', true) ?? [],
            set: fn ($value) => json_encode(
                collect(is_array($value) ? $value : [])
                    ->filter(fn ($imageId) => filled($imageId))
                    ->map(fn ($imageId) => (int) $imageId)
                    ->all(),
                JSON_FORCE_OBJECT
            )
        );
    }

    /**
     * Get the practical info with all keys from PracticalInfo enum
     *
     * @return \Illuminate\Database\Eloquent\Casts\Attribute<array, never>
     */
    protected function practicalInfo(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                $decoded = is_null($value) ? [] : json_decode($value, true);

                // Get all keys from PracticalInfo enum
                $allKeys = collect(PracticalInfo::cases())
                    ->mapWithKeys(fn ($case) => [$case->value => ''])
                    ->all();

                // Merge with existing values
                return array_merge($allKeys, $decoded);
            },
            set: fn ($value) => json_encode($value ?? [])
        );
    }

    /**
     * Build a schema.org TouristTrip JSON-LD object from the trip's model fields.
     *
     * The canonical price lives in the `starting_from_price` accessor (lowest
     * `base_price_pp` across price rows, stored in cents) - the same source that
     * feeds `price_formatted`. Trips without a price are "expected" and get no Offer.
     *
     * A group trip gets an Offer per departure instead, built from the departures as the trip page lists them (see
     * DepartureListing::forTrip()): its price, its dates as the Trip it offers, and how much room is left. A
     * departure without a price gets none.
     *
     * @param  list<array<string, mixed>>  $departures  The departures of a group trip as DepartureListing lists them
     * @return array<string, mixed>
     */
    public function toTouristTripSchema(array $departures = []): array
    {
        $schema = [
            '@type' => 'TouristTrip',
            'name' => $this->name,
            'description' => $this->meta_description,
            'image' => $this->og_image_url,
            'url' => route('trips.show', $this->slug),
        ];

        if ($itinerary = $this->toItinerarySchema()) {
            $schema['itinerary'] = $itinerary;
        }

        if ($this->format === TripFormat::Group) {
            $offers = $this->departureOffers($departures);

            if ($offers !== []) {
                $schema['offers'] = $offers;
            }
        } elseif (! $this->is_expected && $this->starting_from_price !== null) {
            $schema['offers'] = [
                '@type' => 'AggregateOffer',
                'lowPrice' => round($this->starting_from_price / 100, 2),
                'priceCurrency' => config('seo.currency', 'EUR'),
                'availability' => 'https://schema.org/InStock',
                'url' => route('trips.show', $this->slug),
            ];
        }

        return $schema;
    }

    /**
     * Build a schema.org FAQPage JSON-LD object from the trip's frequently asked questions, in the order of the trip
     * page, or null for a trip without any: a page without visible questions gets no FAQPage.
     *
     * @return array<string, mixed>|null
     */
    public function toFaqPageSchema(): ?array
    {
        if ($this->faqs->isEmpty()) {
            return null;
        }

        return [
            '@type' => 'FAQPage',
            'mainEntity' => $this->faqs->map(fn (Faq $faq) => [
                '@type' => 'Question',
                'name' => $faq->question,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq->answer,
                ],
            ])->values()->all(),
        ];
    }

    /**
     * An Offer per departure of a group trip that has a price. The prices are per person; the fees and funds a
     * booking pays once on top are not in them, as on the trip page.
     *
     * @param  list<array<string, mixed>>  $departures
     * @return list<array<string, mixed>>
     */
    private function departureOffers(array $departures): array
    {
        $url = route('trips.show', $this->slug);
        $offers = [];

        foreach ($departures as $departure) {
            if ($departure['price_per_person'] === null) {
                continue;
            }

            $offers[] = [
                '@type' => 'Offer',
                'price' => round($departure['price_per_person'] / 100, 2),
                'priceCurrency' => config('seo.currency', 'EUR'),
                'availability' => match ($departure['availability']) {
                    DepartureListing::FULL => 'https://schema.org/SoldOut',
                    DepartureListing::FEW_SEATS => 'https://schema.org/LimitedAvailability',
                    default => 'https://schema.org/InStock',
                },
                // The last day a place can be requested
                'validThrough' => $departure['requestable_until'],
                'url' => $url,
                'itemOffered' => [
                    '@type' => 'Trip',
                    'name' => $this->name,
                    'departureTime' => $departure['departs_on'],
                    'arrivalTime' => $departure['returns_on'],
                ],
            ];
        }

        return $offers;
    }

    /**
     * Map the trip highlights onto a schema.org ItemList of tourist attractions.
     *
     * Highlights are stored as rows of `title` and `description`. The order is
     * explicit so crawlers keep the editorial sequence instead of re-sorting.
     *
     * @return array<string, mixed>|null
     */
    private function toItinerarySchema(): ?array
    {
        $elements = [];

        foreach ($this->highlights ?? [] as $highlight) {
            $title = trim(strip_tags($highlight['title']));

            if ($title === '') {
                continue;
            }

            $item = [
                '@type' => 'TouristAttraction',
                'name' => $title,
            ];

            $description = trim(strip_tags((string) ($highlight['description'] ?? '')));

            if ($description !== '') {
                $item['description'] = ucfirst($description);
            }

            $elements[] = [
                '@type' => 'ListItem',
                'position' => count($elements) + 1,
                'item' => $item,
            ];
        }

        if ($elements === []) {
            return null;
        }

        return [
            '@type' => 'ItemList',
            'itemListOrder' => 'https://schema.org/ItemListOrderAscending',
            'numberOfItems' => count($elements),
            'itemListElement' => $elements,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
