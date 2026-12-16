<?php

namespace App\Http\Controllers;

use App\DTO\BreadcrumbTrail;
use App\Http\Controllers\Traits\HasPageMetadata;
use App\Models\BlogPost;
use App\Models\Trip;
use App\Services\OgImageService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BlogPostController extends Controller
{
    use HasPageMetadata;

    public function __construct(private readonly OgImageService $ogImages) {}

    public function index(): Response
    {
        $posts = BlogPost::published()
            ->with('heroImage')
            ->latest('published_at')
            ->paginate(12);

        $seo = $this->shareSeo('seo.blog');

        return Inertia::render('Blog/Index', [
            'posts' => $posts,
            'title' => $seo['title'],
            'seo' => $seo,
        ]);
    }

    public function show(string $slug): Response|RedirectResponse
    {
        $post = BlogPost::published()
            ->where('slug', $slug)
            ->with('heroImage')
            ->first();

        // The URL of a renamed post, which links and search results may still point to
        if (! $post) {
            return to_route('blog.show', BlogPost::published()->formerlyKnownAs($slug)->firstOrFail(), 301);
        }

        $overrides = [
            'title' => ($post->meta_title ?: $post->title).' | '.config('app.name'),
            'description' => $post->meta_description ?: $post->excerpt,
            'og_type' => 'article',
            'article_published_time' => $post->published_at?->toIso8601String(),
            'article_modified_time' => $post->lastModifiedAt()?->toIso8601String(),
            ...$this->ogImageSeo($this->ogImages->forImage($post->heroImage, $post->heroImage?->alt ?: $post->title)),
        ];

        $agency = $this->travelAgencySchema();
        $jsonLd = array_merge(
            $post->toBlogPostingSchema(),
            [
                'author' => [
                    '@type' => 'Person',
                    'name' => config('blog.author_name'),
                    'url' => route('about'),
                ],
                // The agency's own node, as a plain Organization with its logo as an ImageObject
                'publisher' => [
                    ...$agency,
                    '@type' => 'Organization',
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => $agency['logo'],
                    ],
                ],
            ],
        );

        $breadcrumbs = BreadcrumbTrail::home()
            ->add(__('nav.blog'), route('blog.index'))
            ->add($post->title);

        $seo = $this->shareSeo(overrides: $overrides, jsonLd: $jsonLd, breadcrumbs: $breadcrumbs);

        $summary = $post->summaryPoints();

        return Inertia::render('Blog/Show', [
            // The body goes along split around the summary, the summary as its points, so neither goes twice
            'post' => $post->makeHidden(['body', 'summary']),
            'body' => $summary ? $post->bodyAroundSummary() : ['intro' => $post->body, 'rest' => ''],
            'summary' => $summary,
            'author' => [
                'name' => config('blog.author_name'),
                'bio' => config('blog.author_bio'),
            ],
            'trips' => $this->relatedTrips($post),
            'title' => $seo['title'],
            'seo' => $seo,
        ]);
    }

    /**
     * The published trips the story goes with, by name, ready for a trip card. As on the trips page, the cards have
     * no use for the gallery paths, which would fetch every gallery.
     *
     * @return Collection<int, Trip>
     */
    private function relatedTrips(BlogPost $post): Collection
    {
        return $post->trips()->with(['destinations', 'heroImage'])->withStartingPrice()->withTravelMode()->published()
            ->orderBy('name')->get()->append(['travel_mode', 'type_display', 'format_display'])
            ->makeHidden(['image_paths', 'visibleDepartures', 'pivot']);
    }
}
