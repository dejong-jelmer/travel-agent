<?php

namespace App\Enums\Trip;

use App\Enums\Traits\HasTranslatableLabel;

/**
 * The texts of the "over deze reis" section, stored in the practical_info column of a trip. The travel period and the
 * departure dates are a short line of plain text, the others rich text.
 */
enum PracticalInfo: string
{
    use HasTranslatableLabel;

    case TravelPeriod = 'travel_period';
    case DepartureDates = 'departure_dates';
    case OutwardJourney = 'outward_journey';
    case ReturnJourney = 'return_journey';
    case LocalTransport = 'local_transport';
    case Accommodation = 'accommodation';
    case Additional = 'additional';

    public const MAX_SHORT_TEXT_LENGTH = 160;

    public const MAX_RICH_TEXT_LENGTH = 5000;

    public function isShortText(): bool
    {
        return in_array($this, [self::TravelPeriod, self::DepartureDates], true);
    }

    protected function getLabelKey(): string
    {
        return 'trip.practical-info.sections';
    }
}
