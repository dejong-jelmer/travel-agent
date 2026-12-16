<?php

namespace App\Services\Validation;

use App\Enums\Transport;
use App\Enums\Trip\FitKind;
use App\Enums\Trip\HeroFocus;
use App\Enums\Trip\HighlightCategory;
use App\Enums\Trip\ItemType;
use App\Enums\Trip\KeyFactIcon;
use App\Enums\Trip\PracticalInfo;
use App\Enums\Trip\PriceLabel;
use App\Enums\Trip\TimetableDirection;
use App\Enums\Trip\TripFormat;
use App\Enums\Trip\TripType;
use App\Models\Faq;
use App\Models\SleepingOption;
use App\Models\Trip;
use App\Models\TripFitPoint;
use App\Models\TripTimetableRow;
use App\Models\TripTip;
use App\Rules\NoOverlappingPricePeriods;
use App\Services\TripContentParser;
use Illuminate\Validation\Rule;

class TripValidationRules
{
    public static function basic(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'highlights_title' => ['nullable', 'string', 'max:'.Trip::MAX_HIGHLIGHTS_TITLE_LENGTH],
            'highlights' => ['nullable', 'array'],
            'highlights.*.title' => ['nullable', 'string', 'max:255', 'distinct:ignore_case', 'required_with:highlights.*.description'],
            'highlights.*.description' => ['nullable', 'string', 'max:500'],
            'highlights.*.category' => ['nullable', 'string', Rule::enum(HighlightCategory::class)],
            'subtitle' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
        ];
    }

    /**
     * The journey section is empty or the key of a section in the submitted description. The first section opens the trip page in the top card and cannot be chosen.
     */
    public static function storySections(mixed $description): array
    {
        $keys = array_column(
            app(TripContentParser::class)->storySections(is_string($description) ? $description : null),
            'key'
        );

        return [
            'journey_section' => ['nullable', 'string', Rule::in($keys)],
        ];
    }

    /**
     * Every section photo is one of the gallery images of the trip. The request already drops the keys that are not
     * a section of the submitted description.
     */
    public static function sectionImages(Trip $trip): array
    {
        return [
            'section_images' => ['array'],
            'section_images.*' => ['integer', Rule::in($trip->images()->pluck('id')->all())],
        ];
    }

    public static function keyFacts(): array
    {
        return [
            'key_facts' => ['nullable', 'array', 'max:'.Trip::MAX_KEY_FACTS],
            'key_facts.*.label' => ['required', 'string', 'max:'.Trip::MAX_KEY_FACT_LABEL_LENGTH],
            'key_facts.*.value' => ['required', 'string', 'max:'.Trip::MAX_KEY_FACT_VALUE_LENGTH],
            'key_facts.*.icon' => ['required', 'string', Rule::enum(KeyFactIcon::class)],
        ];
    }

    public static function prices(): array
    {
        return [
            'prices' => ['nullable', 'array', new NoOverlappingPricePeriods],
            'prices.*.base_price_pp' => ['required', 'numeric', 'min:0'],
            'prices.*.single_supplement' => ['required', 'numeric', 'min:0'],
            'prices.*.valid_from' => ['required', 'date'],
            'prices.*.valid_until' => ['required', 'date', 'after_or_equal:prices.*.valid_from'],
            'prices.*.label' => ['required', 'string', Rule::enum(PriceLabel::class)],
        ];
    }

    public static function settings(): array
    {
        return [
            'active' => ['boolean'],
            'type' => ['required', 'string', Rule::enum(TripType::class)],
            'featured' => ['boolean'],
            'published_at' => ['required', 'date'],
            'min_advance_days' => ['nullable', 'integer', 'min:0', 'max:730'],
        ];
    }

    /**
     * The format is one of the TripFormat cases. An existing trip keeps its format once it is locked, see
     * Trip::hasLockedFormat().
     */
    public static function format(?Trip $trip = null): array
    {
        return [
            'format' => [
                'required',
                'string',
                Rule::enum(TripFormat::class),
                function (string $attribute, mixed $value, \Closure $fail) use ($trip) {
                    if ($trip && $value !== $trip->format->value && $trip->hasLockedFormat()) {
                        $fail(__('trip.format.locked.'.$trip->format->value));
                    }
                },
            ],
        ];
    }

    public static function seo(): array
    {
        return [
            'meta_title' => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:160'],
        ];
    }

    public static function destinations(): array
    {
        return [
            'destinations' => ['required', 'array'],
        ];
    }

    public static function transport(): array
    {
        return [
            'transport' => ['array'],
            'transport.*' => [
                'required',
                'string',
                Rule::enum(Transport::class),
            ],
        ];
    }

    public static function heroImageStore(): array
    {

        return [
            'heroImage' => ['required', ...ImageValidationRules::baseImage()],
            ...ImageValidationRules::alt('hero_image_alt'),
        ];
    }

    public static function heroImageUpdate(): array
    {
        return [
            'heroImage' => ['nullable', ...ImageValidationRules::baseImageOrString()],
            ...ImageValidationRules::alt('hero_image_alt'),
        ];
    }

    /**
     * The focus point is one of the positions of the 3x3 grid in the admin form; empty keeps the hero image centred.
     */
    public static function heroFocus(): array
    {
        return [
            'hero_focus' => ['nullable', 'string', Rule::enum(HeroFocus::class)],
        ];
    }

    public static function imagesStore(): array
    {
        return [
            'images' => ['required', 'array'],
            'images.*' => ['required', ...ImageValidationRules::baseImage()],
        ];
    }

    public static function imagesUpdate(): array
    {
        return [
            'images' => ['nullable', 'array'],
            'images.*' => ImageValidationRules::baseImageOrString(),
        ];
    }

    public static function items(): array
    {
        return [
            'items' => ['nullable', 'array'],
            'items.*.type' => ['required', 'string', Rule::enum(ItemType::class)],
            'items.*.item' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * The frequently asked questions, in display order. A row with an id updates that question, which has to belong
     * to the trip being saved; a new trip has no questions yet, so on create a row cannot have an id.
     */
    public static function faqs(?Trip $trip = null): array
    {
        return [
            'faqs' => ['nullable', 'array'],
            'faqs.*.id' => $trip
                ? ['nullable', 'integer', 'distinct', Rule::exists(Faq::class, 'id')->where('trip_id', $trip->id)]
                : ['prohibited'],
            'faqs.*.question' => ['required', 'string', 'max:'.Faq::MAX_QUESTION_LENGTH],
            'faqs.*.answer' => ['required', 'string', 'max:'.Faq::MAX_ANSWER_LENGTH],
        ];
    }

    /**
     * The "past deze reis bij je" block: whether it shows, its own closing line, and per kind its points in display
     * order. A block that shows needs at least one point that fits.
     */
    public static function fitPoints(): array
    {
        $rules = [
            'show_fit_points' => ['boolean'],
            'fit_closing_line' => ['nullable', 'string', 'max:'.Trip::MAX_FIT_CLOSING_LINE_LENGTH],
            'fit_points' => ['array:'.implode(',', array_column(FitKind::cases(), 'value'))],
        ];

        foreach (FitKind::cases() as $kind) {
            $rules["fit_points.{$kind->value}"] = ['array', 'max:'.TripFitPoint::MAX_PER_KIND];
            $rules["fit_points.{$kind->value}.*.text"] = ['required', 'string', 'max:'.TripFitPoint::MAX_TEXT_LENGTH];
        }

        $rules['fit_points.'.FitKind::Fits->value][] = 'required_if_accepted:show_fit_points';

        return $rules;
    }

    /**
     * The submitted points with a list for every kind: FormData leaves out an empty list, so a kind without points is
     * missing altogether.
     *
     * @return array<string, mixed>
     */
    public static function fitPointsInput(mixed $input): array
    {
        return array_merge(
            array_fill_keys(array_column(FitKind::cases(), 'value'), []),
            is_array($input) ? $input : [],
        );
    }

    /**
     * The texts of the "over deze reis" section: a short line for the travel period and the departure dates, rich
     * text for the others.
     */
    public static function practicalInfo(): array
    {
        $rules = [
            'practical_info' => ['nullable', 'array:'.implode(',', array_column(PracticalInfo::cases(), 'value'))],
        ];

        foreach (PracticalInfo::cases() as $section) {
            $max = $section->isShortText() ? PracticalInfo::MAX_SHORT_TEXT_LENGTH : PracticalInfo::MAX_RICH_TEXT_LENGTH;
            $rules["practical_info.{$section->value}"] = ['nullable', 'string', 'max:'.$max];
        }

        return $rules;
    }

    /**
     * The rest of the "over deze reis" section: its heading, the tips in display order, the timetable per direction in
     * display order with its disclaimer, and the sleeping options the trip offers in display order, with what differs
     * on this route.
     */
    public static function about(): array
    {
        $rules = [
            'about_title' => ['nullable', 'string', 'max:80'],
            'tips' => ['array', 'max:'.TripTip::MAX_PER_TRIP],
            'tips.*.title' => ['required', 'string', 'max:'.TripTip::MAX_TITLE_LENGTH],
            'tips.*.text' => ['required', 'string', 'max:'.TripTip::MAX_TEXT_LENGTH],
            'timetable' => ['array:'.implode(',', array_column(TimetableDirection::cases(), 'value'))],
            'timetable_disclaimer' => ['nullable', 'string', 'max:255'],
            'sleeping_options' => ['array'],
            'sleeping_options.*' => ['integer', 'distinct', Rule::exists(SleepingOption::class, 'id')],
            'route_exceptions' => ['nullable', 'string', 'max:500'],
        ];

        foreach (TimetableDirection::cases() as $direction) {
            $rules["timetable.{$direction->value}"] = ['array', 'max:'.TripTimetableRow::MAX_PER_DIRECTION];
            $rules["timetable.{$direction->value}.*.station"] = ['required', 'string', 'max:'.TripTimetableRow::MAX_STATION_LENGTH];
            $rules["timetable.{$direction->value}.*.time"] = ['required', 'date_format:H:i'];
        }

        return $rules;
    }

    /**
     * The submitted tips with the text of a tip left empty in the editor as null, so it counts as missing.
     *
     * @return array<int|string, mixed>
     */
    public static function tipsInput(mixed $input): array
    {
        return collect(is_array($input) ? $input : [])
            ->map(fn (mixed $tip) => is_array($tip) && isset($tip['text'])
                && preg_replace('/\s+/u', '', html_entity_decode(strip_tags((string) $tip['text']))) === ''
                    ? [...$tip, 'text' => null]
                    : $tip)
            ->all();
    }

    /**
     * The submitted timetable with a list for every direction: FormData leaves out an empty list, so a direction
     * without rows is missing altogether.
     *
     * @return array<string, mixed>
     */
    public static function timetableInput(mixed $input): array
    {
        return array_merge(
            array_fill_keys(array_column(TimetableDirection::cases(), 'value'), []),
            is_array($input) ? $input : [],
        );
    }

    public static function blockedDates(): array
    {
        return [
            'blocked_dates' => ['nullable', 'array'],
            'blocked_dates.dates' => ['nullable', 'array'],
            'blocked_dates.dates.*' => Rule::anyOf([
                ['array', 'in_array_keys:start,end'],
                ['nullable', 'date', 'after_or_equal:today'],
            ]),
            'blocked_dates.dates.*.start' => ['nullable', 'date', 'after_or_equal:today'],
            'blocked_dates.dates.*.end' => ['nullable', 'date'],

            'blocked_dates.weekdays' => ['nullable', 'array'],
            'blocked_dates.weekdays.*' => ['integer', 'between:0,6'],
        ];
    }
}
