<?php

namespace App\Services;

use App\Enums\Trip\PracticalInfo;
use App\Enums\Trip\TimetableDirection;
use App\Models\SleepingOption;
use App\Models\Trip;
use App\Models\TripTimetableRow;
use App\Models\TripTip;

/**
 * The "over deze reis" section of the trip page: the practical story of the journey, from the travel period down to the
 * local transport. Every block is left out when it has nothing to show, and the section as a whole when none has.
 */
class TripAboutService
{
    /**
     * The section ready for display, with the blocks in page order; null when every block is empty. Needs the tips,
     * the timetable rows and the sleeping options of the trip loaded.
     *
     * The texts are null when empty; period lists the travel period and the departure dates that are filled in. The
     * sleeping block holds the options in the trip's order with the notes of those options and the trip's route
     * exceptions as lines below them, the timetable its rows per direction with the disclaimer, the trip's own or the
     * default one.
     *
     * @return array{
     *     title: string|null,
     *     period: list<array{label: string, text: string}>,
     *     outward: array{title: string, html: string}|null,
     *     return: array{title: string, html: string}|null,
     *     tips: list<array{title: string, text: string}>,
     *     sleeping: array{options: list<array<string, mixed>>, notes: list<string>}|null,
     *     timetable: array{outbound: list<array{station: string, time: string}>, return: list<array{station: string, time: string}>, disclaimer: string}|null,
     *     localTransport: array{title: string, html: string}|null,
     *     accommodation: array{title: string, html: string}|null,
     *     additional: array{title: string, html: string}|null,
     * }|null
     */
    public function forDisplay(Trip $trip): ?array
    {
        $info = $trip->practical_info;
        $text = fn (PracticalInfo $section) => filled($info[$section->value] ?? null)
            ? ['title' => $section->label(), 'html' => $info[$section->value]]
            : null;

        $blocks = [
            'period' => collect([PracticalInfo::TravelPeriod, PracticalInfo::DepartureDates])
                ->filter(fn (PracticalInfo $section) => filled($info[$section->value] ?? null))
                ->map(fn (PracticalInfo $section) => ['label' => $section->label(), 'text' => $info[$section->value]])
                ->values()
                ->all(),
            'outward' => $text(PracticalInfo::OutwardJourney),
            'return' => $text(PracticalInfo::ReturnJourney),
            'tips' => $trip->tips->map(fn (TripTip $tip) => ['title' => $tip->title, 'text' => $tip->text])->values()->all(),
            'sleeping' => $this->sleeping($trip),
            'timetable' => $this->timetable($trip),
            'localTransport' => $text(PracticalInfo::LocalTransport),
            'accommodation' => $text(PracticalInfo::Accommodation),
            'additional' => $text(PracticalInfo::Additional),
        ];

        if (! array_filter($blocks)) {
            return null;
        }

        return ['title' => $trip->about_title, ...$blocks];
    }

    /**
     * The comparison of the sleeping options the trip offers, null when it offers none.
     *
     * @return array{options: list<array<string, mixed>>, notes: list<string>}|null
     */
    private function sleeping(Trip $trip): ?array
    {
        if ($trip->sleepingOptions->isEmpty()) {
            return null;
        }

        return [
            'options' => $trip->sleepingOptions
                ->map(fn (SleepingOption $option) => $option->only(['id', 'label', ...SleepingOption::COMPARISON_FIELDS]))
                ->values()
                ->all(),
            'notes' => $trip->sleepingOptions->pluck('note')
                ->push($trip->route_exceptions)
                ->filter(fn (?string $note) => filled($note))
                ->values()
                ->all(),
        ];
    }

    /**
     * The timetable per direction, null when it has no rows.
     *
     * @return array{outbound: list<array{station: string, time: string}>, return: list<array{station: string, time: string}>, disclaimer: string}|null
     */
    private function timetable(Trip $trip): ?array
    {
        if ($trip->timetableRows->isEmpty()) {
            return null;
        }

        $rowsOf = fn (TimetableDirection $direction) => $trip->timetableRows
            ->filter(fn (TripTimetableRow $row) => $row->direction === $direction)
            ->map(fn (TripTimetableRow $row) => ['station' => $row->station, 'time' => $row->time])
            ->values()
            ->all();

        return [
            'outbound' => $rowsOf(TimetableDirection::Outbound),
            'return' => $rowsOf(TimetableDirection::Return),
            'disclaimer' => $trip->timetable_disclaimer ?: config('trip-about.timetable_disclaimer'),
        ];
    }
}
