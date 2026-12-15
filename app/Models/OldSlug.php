<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A slug a trip or blog post had before it was renamed, so its old URL can redirect to the new one.
 */
class OldSlug extends Model
{
    protected $fillable = ['sluggable_type', 'sluggable_id', 'slug'];

    /**
     * @return MorphTo<Model, $this>
     */
    public function sluggable(): MorphTo
    {
        return $this->morphTo();
    }
}
