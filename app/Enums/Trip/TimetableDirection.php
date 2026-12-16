<?php

namespace App\Enums\Trip;

/**
 * The direction of a timetable row: a departure time on the way out, or an arrival time on the way back.
 */
enum TimetableDirection: string
{
    case Outbound = 'outbound';
    case Return = 'return';
}
