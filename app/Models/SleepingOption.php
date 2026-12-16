<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A way to sleep in a night train, such as a couchette for four or a sleeper. The options are shared by every night
 * train trip, so their texts are maintained once; a trip links to the options it offers, in its own order.
 */
class SleepingOption extends Model
{
    use HasFactory;

    /**
     * The rows of the comparison on the trip page, in display order: each a column of the option.
     */
    public const COMPARISON_FIELDS = ['space', 'lockable', 'washing', 'bed', 'breakfast'];

    public const MAX_LABEL_LENGTH = 40;

    public const MAX_VALUE_LENGTH = 120;

    public const MAX_NOTE_LENGTH = 500;

    protected $fillable = [
        'label',
        'space',
        'lockable',
        'washing',
        'bed',
        'breakfast',
        'note',
    ];

    /**
     * @return BelongsToMany<Trip, $this>
     */
    public function trips(): BelongsToMany
    {
        return $this->belongsToMany(Trip::class)->withPivot('order');
    }
}
