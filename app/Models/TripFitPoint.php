<?php

namespace App\Models;

use App\Enums\Trip\FitKind;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A point of the "past deze reis bij je" block of a trip: one that fits the traveller or one that fits less well,
 * shown in the order set in the admin.
 *
 * The rows are removed along with their trip by the database, so only when a trip is force deleted: a soft deleted
 * trip keeps its points, and gets them back when it is restored.
 *
 * @property Trip $trip
 */
class TripFitPoint extends Model
{
    use HasFactory;

    // Short enough to scan
    public const MAX_TEXT_LENGTH = 120;

    public const MAX_PER_KIND = 8;

    protected $fillable = [
        'kind',
        'text',
        'order',
    ];

    protected $casts = [
        'kind' => FitKind::class,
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
