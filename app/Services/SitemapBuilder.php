<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Trip;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapBuilder
{
    /**
     * Route names of the static pages that belong in the sitemap, each with the Inertia page component it renders.
     *
     * Pages that are served with a noindex header, such as the privacy
     * statement and the terms and conditions, are deliberately left out.
     * Listing them here would contradict their own robots meta tag.
     *
     * @var array<string, string>
     */
    public const STATIC_PAGES = [
        'home' => 'Home',
        'about' => 'About',
        'trips.index' => 'Trip/Index',
        'blog.index' => 'Blog/Index',
        'guarantee' => 'Guarantee',
        'vvkr' => 'VvKR',
        'sustainability' => 'Sustainability',
    ];

    /**
     * Build a sitemap containing every publicly indexable page.
     *
     * URLs are built from route names, so they always match the canonical
     * URL the application itself generates.
     */
    public function build(): Sitemap
    {
        $sitemap = Sitemap::create();

        foreach (self::STATIC_PAGES as $name => $component) {
            $url = Url::create(route($name));

            if ($modified = $this->pageLastModified($component)) {
                $url->setLastModificationDate($modified);
            }

            $sitemap->add($url);
        }

        Trip::published()->withMax('departures', 'updated_at')->get()->each(
            fn (Trip $trip) => $sitemap->add(
                Url::create(route('trips.show', $trip->slug))
                    ->setLastModificationDate($this->tripLastModified($trip))
            )
        );

        // Only the columns the url and its lastmod need: the body of every story would otherwise be fetched
        BlogPost::published()->get(['id', 'slug', 'published_at', 'updated_at'])->each(
            fn (BlogPost $post) => $sitemap->add(
                Url::create(route('blog.show', $post->slug))
                    // A published story always has a publication date, so it always has a last modification
                    ->setLastModificationDate($post->lastModifiedAt() ?? $post->published_at)
            )
        );

        return $sitemap;
    }

    /**
     * When a static page last changed: the modification time of its page component. A deploy pulls from Git, which
     * only touches the files that changed, so the time moves with each change to the page itself. Text that lives
     * in the translation files only does not move it.
     *
     * Null, with a warning in the log, when the component cannot be read: the page then goes in without a lastmod,
     * instead of with one in 1970 or taking the whole sitemap down.
     */
    private function pageLastModified(string $component): ?CarbonInterface
    {
        $path = resource_path("js/Pages/{$component}.vue");
        $modified = is_file($path) ? filemtime($path) : false;

        if ($modified === false) {
            Log::warning('Sitemap page component not found, its page is listed without a lastmod.', [
                'component' => $component,
                'path' => $path,
            ]);

            return null;
        }

        return Carbon::createFromTimestamp($modified, config('app.timezone'));
    }

    /**
     * When the page of a trip last changed: the trip itself, or one of its departures, which the page of a group
     * trip lists. Needs the latest departure loaded as departures_max_updated_at.
     */
    private function tripLastModified(Trip $trip): CarbonInterface
    {
        $departure = $trip->getAttribute('departures_max_updated_at');

        if ($departure === null) {
            return $trip->updated_at;
        }

        return Carbon::parse($departure)->max($trip->updated_at);
    }
}
