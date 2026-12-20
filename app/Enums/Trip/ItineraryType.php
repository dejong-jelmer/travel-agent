<?php

namespace App\Enums\Trip;

use App\Enums\Traits\HasTranslatableLabel;
use App\Enums\Traits\Selectable;

/**
 * The kind of day an itinerary item covers: a day spent travelling by (night) train, a day at the destination, or an
 * optional day the traveler can add to the trip.
 */
enum ItineraryType: string
{
    use HasTranslatableLabel,
        Selectable;

    case NightTrain = 'night_train';
    case Train = 'train';
    case Stay = 'stay';
    case Optional = 'optional';

    protected function getLabelKey(): string
    {
        return 'itinerary.type';
    }
}
