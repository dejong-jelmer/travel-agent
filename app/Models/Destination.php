<?php

namespace App\Models;

use App\Enums\Destination\TravelInfo;
use App\Models\Traits\Sortable;
use App\Services\CountryService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property \App\Models\Country|null $country
 */
class Destination extends Model
{
    use HasFactory,
        SoftDeletes,
        Sortable;

    // The "praktisch in" block on the trip page: at most four facts, each label and value short enough to stay within
    // two lines. Keep in sync with the constants in DestinationPracticalFacts.vue
    public const MAX_PRACTICAL_FACTS = 4;

    public const MAX_PRACTICAL_FACT_LABEL_LENGTH = 24;

    public const MAX_PRACTICAL_FACT_VALUE_LENGTH = 140;

    protected $perPage = 15;

    protected $fillable = [
        'country_code',
        'name',
        'region',
        'travel_info',
        'practical_facts',
        // The future page about the destination: not used yet, so no form edits them
        'page_url',
        'page_published',
    ];

    protected $casts = [
        'travel_info' => 'array',
        // A list of ['label' => ..., 'value' => ...] in display order, null without facts
        'practical_facts' => 'array',
        'page_published' => 'boolean',
    ];

    protected $appends = [];

    protected $searchable = ['country_code', 'name', 'region'];

    protected $sortable = ['id', 'country_code', 'name', 'region'];

    public function trips(): BelongsToMany
    {
        return $this->belongsToMany(Trip::class);
    }

    public function travelInfo(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                $rawValue = $value;

                // First check if this destination has travel_info
                if (is_null($rawValue)) {
                    // Or retrieve travel_info from country by country_code (region = null)
                    $rawValue = static::where('country_code', $this->country_code)
                        ->whereNull('region')
                        ->value('travel_info');
                }
                $decoded = match (true) {
                    is_null($rawValue), $rawValue === '' => [],
                    is_array($rawValue) => $rawValue,
                    default => json_decode($rawValue, true) ?? []
                };

                // Get all keys from TravelInfo enum
                $allKeys = collect(TravelInfo::cases())
                    ->mapWithKeys(fn ($case) => [$case->value => ''])
                    ->all();

                // Merge with existing values
                return array_merge($allKeys, $decoded);
            }
        );
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_code', 'code');
    }

    /**
     * The destination whose practical facts apply here: this one when it has facts of its own, otherwise, for a region,
     * the destination of its country, as with travel_info. Null when neither has facts.
     */
    public function practicalFactsSource(): ?self
    {
        if (! empty($this->practical_facts)) {
            return $this;
        }

        if ($this->region === null) {
            return null;
        }

        $country = static::where('country_code', $this->country_code)->whereNull('region')->first();

        return empty($country->practical_facts) ? null : $country;
    }

    public static function fallbackExists(string $fallbackCountryCode): bool
    {
        return self::where('country_code', $fallbackCountryCode)
            ->whereNull('region')
            ->exists();
    }

    public static function createFallback(array $fields): self
    {
        return self::create([
            'country_code' => $fields['country_code'],
            'name' => CountryService::getTranslatedCountryName($fields['country_code']),
            'region' => null,
            'travel_info' => $fields['travel_info'],
        ]);
    }
}
