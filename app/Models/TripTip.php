<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A tip of the "over deze reis" section of a trip, shown as a card in the order set in the admin.
 *
 * The rows are removed along with their trip by the database, so only when a trip is force deleted.
 *
 * @property Trip $trip
 */
class TripTip extends Model
{
    use HasFactory;

    public const MAX_PER_TRIP = 4;

    public const MAX_TITLE_LENGTH = 80;

    // Rich text from the editor, its markup included
    public const MAX_TEXT_LENGTH = 2000;

    protected $fillable = [
        'title',
        'text',
        'order',
    ];

    protected $casts = [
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
