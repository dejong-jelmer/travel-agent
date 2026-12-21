<?php

namespace App\Services;

use App\Enums\Trip\ItineraryType;
use App\Models\Image;
use App\Models\Itinerary;
use App\Models\Trip;

class ItineraryService
{
    /**
     * The itinerary of a trip ready for display on the trip page, in the order set in the admin.
     *
     * Consecutive items with the same accommodation share one accommodation label, given to the first item of that
     * run and counting all days the run covers: an item for days 3-6 counts for 4. The other items of the run and
     * the items without accommodation get null. A night train is spent on board, so its label says the traveler
     * spends the night there, and it never shares a run with an item of another type. Optional days never share a run
     * with the rest either, so their nights are not counted in the label of the trip itself.
     *
     * The admin numbers the optional days along with the others, but they are not days of the trip itself: an
     * optional item gets no day numbers, and the items after it move up by the days it covers. day_count is the
     * number of days an item covers.
     *
     * @return list<array{id: int, type: string, day_from: int|null, day_to: int|null, day_count: int, title: string, description: string, accommodation_label: string|null, remark: string|null, image: Image|null}>
     */
    public function forDisplay(Trip $trip): array
    {
        $itineraries = $trip->itineraries;
        $accommodationLabels = $this->accommodationLabels($itineraries->all());
        $optionalDays = 0;

        return $itineraries->map(function (Itinerary $itinerary, int $index) use ($accommodationLabels, &$optionalDays) {
            $dayCount = $this->dayCount($itinerary);
            $optional = $itinerary->type === ItineraryType::Optional;
            $shift = $optionalDays;
            if ($optional) {
                $optionalDays += $dayCount;
            }

            return [
                'id' => $itinerary->id,
                'type' => $itinerary->type->value,
                'day_from' => $optional ? null : $itinerary->day_from - $shift,
                'day_to' => $optional || $itinerary->day_to === null ? null : $itinerary->day_to - $shift,
                'day_count' => $dayCount,
                'title' => $itinerary->title,
                'description' => $itinerary->description,
                'accommodation_label' => $accommodationLabels[$index] ?? null,
                'remark' => $itinerary->remark,
                'image' => $itinerary->image,
            ];
        })->all();
    }

    /**
     * The number of days an item covers: an item for days 3-6 covers 4.
     */
    private function dayCount(Itinerary $itinerary): int
    {
        return ($itinerary->day_to ?? $itinerary->day_from) - $itinerary->day_from + 1;
    }

    /**
     * The accommodation label of every run of consecutive items with the same accommodation, keyed by the index of
     * the first item of the run.
     *
     * @param  list<Itinerary>  $itineraries
     * @return array<int, string>
     */
    private function accommodationLabels(array $itineraries): array
    {
        $runs = [];
        $runStart = null;

        foreach ($itineraries as $index => $itinerary) {
            $accommodation = trim((string) $itinerary->accommodation);
            // Train and stay days share runs, a night train and optional days each keep to their own
            $group = match ($itinerary->type) {
                ItineraryType::NightTrain, ItineraryType::Optional => $itinerary->type,
                ItineraryType::Train, ItineraryType::Stay => null,
            };

            if ($accommodation === '') {
                $runStart = null;

                continue;
            }

            if ($runStart === null
                || $runs[$runStart]['accommodation'] !== $accommodation
                || $runs[$runStart]['group'] !== $group) {
                $runStart = $index;
                $runs[$runStart] = ['accommodation' => $accommodation, 'group' => $group, 'days' => 0];
            }

            $runs[$runStart]['days'] += $this->dayCount($itinerary);
        }

        return array_map(
            fn (array $run) => trans_choice(
                $run['group'] === ItineraryType::NightTrain ? 'itinerary.night_train_accommodation_label' : 'itinerary.accommodation_label',
                $run['days'],
                ['accommodation' => $run['accommodation']]
            ),
            $runs
        );
    }
}
