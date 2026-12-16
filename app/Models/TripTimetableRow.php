<?php

namespace App\Models;

use App\Enums\Trip\TimetableDirection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A row of the timetable of a trip: a Dutch station with its departure time on the way out, or its arrival time on the
 * way back, in the order set in the admin per direction.
 *
 * The rows are removed along with their trip by the database, so only when a trip is force deleted.
 *
 * @property Trip $trip
 * @property TimetableDirection $direction
 */
class TripTimetableRow extends Model
{
    use HasFactory;

    public const MAX_PER_DIRECTION = 8;

    public const MAX_STATION_LENGTH = 60;

    protected $fillable = [
        'direction',
        'station',
        'time',
        'order',
    ];

    protected $casts = [
        'direction' => TimetableDirection::class,
        'order' => 'integer',
    ];

    /**
     * @return BelongsTo<Trip, $this>
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
