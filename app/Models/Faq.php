<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A frequently asked question about a trip, shown on the trip page in the order set in the admin.
 *
 * The rows are removed along with their trip by the database, so only when a trip is force deleted: a soft deleted
 * trip keeps its questions, and gets them back when it is restored.
 *
 * @property Trip $trip
 */
class Faq extends Model
{
    use HasFactory;

    public const MAX_QUESTION_LENGTH = 255;

    public const MAX_ANSWER_LENGTH = 2000;

    protected $fillable = [
        'question',
        'answer',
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
