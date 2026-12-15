<?php

namespace App\Models\Traits;

use App\Models\OldSlug;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Remembers the slugs a model had before, so links to its old URL can redirect to the current one.
 */
trait KeepsOldSlugs
{
    protected static function bootKeepsOldSlugs(): void
    {
        static::saved(function (self $model) {
            if (! $model->wasRecentlyCreated && ! $model->wasChanged('slug')) {
                return;
            }

            // A slug in use again belongs to the model that has it now
            OldSlug::where('sluggable_type', $model->getMorphClass())
                ->where('slug', $model->slug)
                ->delete();

            $previous = $model->getPrevious()['slug'] ?? null;

            if ($model->wasChanged('slug') && $previous) {
                OldSlug::updateOrCreate(
                    ['sluggable_type' => $model->getMorphClass(), 'slug' => $previous],
                    ['sluggable_id' => $model->getKey()],
                );
            }
        });
    }

    /**
     * @return MorphMany<OldSlug, $this>
     */
    public function oldSlugs(): MorphMany
    {
        return $this->morphMany(OldSlug::class, 'sluggable');
    }

    /**
     * Scope a query to the model that had this slug before.
     */
    #[Scope]
    protected function formerlyKnownAs(Builder $query, string $slug): void
    {
        $query->whereHas('oldSlugs', fn (Builder $q) => $q->where('slug', $slug));
    }
}
