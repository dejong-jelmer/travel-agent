<?php

namespace App\Http\Controllers;

use App\DTO\BreadcrumbTrail;
use App\Enums\Trip\ItemType;
use App\Http\Controllers\Traits\HasPageMetadata;
use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\Faq;
use App\Models\Testimonial;
use App\Models\Trip;
use App\Services\CountryService;
use App\Services\DepartureListing;
use App\Services\ItineraryService;
use App\Services\OgImageService;
use App\Services\TripAboutService;
use App\Services\TripContentParser;
use App\Services\TripItemService;
use Inertia\Inertia;
use Inertia\Response;

class TripController extends Controller
{
    use HasPageMetadata;

    public function __construct(
        private readonly CountryService $countryService,
        private readonly OgImageService $ogImages,
        private readonly TripContentParser $contentParser,
        private readonly ItineraryService $itineraries,
        private readonly DepartureListing $departures,
        private readonly TripAboutService $about,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        // The trip cards have no use for the gallery paths, which would fetch every trip's gallery
        $trips = Trip::with(['heroImage', 'destinations.country'])->withStartingPrice()->withTravelMode()->published()->get()
            ->append(['travel_mode', 'type_display', 'format_display'])->makeHidden(['image_paths', 'visibleDepartures']);
        $seo = $this->shareSeo('seo.trips');

        return Inertia::render('Trip/Index', [
            'title' => $seo['title'],
            'trips' => $trips,
            'countries' => $this->countryService->getCountriesForTrips($trips),
            'seo' => $seo,
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Trip $trip): Response
    {
        $trip->load(['heroImage', 'images', 'destinations', 'itineraries', 'itineraries.image', 'items', 'faqs', 'fitPoints', 'prices', 'visibleDepartures', 'tips', 'timetableRows', 'sleepingOptions']);
        $trip->loadTravelMode();
        // The travel information, the practical facts and the future page of the destinations stay out of the page:
        // the facts only go along ready for display, in practical
        $trip->destinations->each->makeHidden(['travel_info', 'practical_facts', 'page_url', 'page_published']);
        [$descriptionSections, $journeySection] = $this->descriptionSections($trip);

        $departures = $this->departures->forTrip($trip);
        $items = TripItemService::forDisplay($trip);

        $breadcrumbs = BreadcrumbTrail::home()
            ->add(__('trip.title_index'), route('trips.index'))
            ->add($trip->name);

        $jsonLd = array_merge($trip->toTouristTripSchema($departures), [
            'provider' => $this->travelAgencySchema(),
        ]);

        // The FAQPage only goes along when the page shows questions
        if ($faqPage = $trip->toFaqPageSchema()) {
            $jsonLd = ['@graph' => [$jsonLd, $faqPage]];
        }

        $seo = $this->shareSeo(overrides: [
            'title' => $trip->meta_title.' | '.config('app.name'),
            'description' => $trip->meta_description,
            ...$this->ogImageSeo($this->ogImages->forImage($trip->heroImage, $trip->heroImage?->alt ?: $trip->name)),
            // Same sizes as the hero image in TripHero
            ...$this->preloadImageSeo($trip->heroImage, '100vw'),
        ], jsonLd: $jsonLd, breadcrumbs: $breadcrumbs);

        return Inertia::render('Trip/Show', [
            'title' => $seo['title'],
            // The description is only sent split into sections, the highlights, their title, the itinerary, the
            // questions, the items, the fit points and the "over deze reis" section only ready for display, so none
            // of them goes along twice
            'trip' => $trip->makeHidden([
                'description', 'highlights', 'highlights_title', 'itineraries', 'faqs', 'items', 'fitPoints',
                'show_fit_points', 'visibleDepartures', 'practical_info', 'about_title',
                'timetable_disclaimer', 'route_exceptions', 'tips', 'timetableRows', 'sleepingOptions',
            ])->append(['type_display', 'format_display']),
            // The departures of a group trip that can still be requested; empty for an individual trip
            'departures' => $departures,
            'departureFees' => $this->departures->feesPerBooking(),
            'descriptionSections' => $descriptionSections,
            // The section about the journey there, full width below the cards; null without one
            'journeySection' => $journeySection,
            'highlights' => $this->highlights($trip),
            // The trip's own heading above the highlights, null for the default one of the page
            'highlightsTitle' => $trip->highlights_title,
            'itinerary' => $this->itineraries->forDisplay($trip),
            'testimonials' => $this->testimonials($trip),
            'faqs' => $this->faqs($trip),
            // The "past deze reis bij je" block, null when it is switched off
            'fitPoints' => $this->fitPoints($trip),
            'stories' => $this->stories($trip),
            // What the trip includes, what it does not and what can be added: lists of texts, each possibly empty
            'includedItems' => $items[ItemType::Inclusion->value],
            'excludedItems' => $items[ItemType::Exclusion->value],
            'optionalItems' => $items[ItemType::Optional->value],
            // The "over deze reis" section with only the blocks that have content, null when none has
            'about' => $this->about->forDisplay($trip),
            // The "praktisch in" blocks, one per destination with practical facts; empty when none has any
            'practical' => $this->practical($trip),
            'breadcrumbs' => $breadcrumbs->toArray(),
            'seo' => $seo,
        ]);
    }

    /**
     * Split the description into sections, and take the journey section out of them. The first section opens the
     * page in the top card and is never the journey section; without a journey section, or when the stored key no
     * longer matches a title, the journey section is null and every section stays in the list.
     *
     * Every section after the first, the journey section included, gets the id of the gallery image shown next to
     * it, or null without one. The journey section gets the trip's travel mode as its variant, so it looks the same on
     * every trip that travels the same way.
     *
     * @return array{
     *     list<array{key: string, title: string|null, html: string, image_id: int|null}>,
     *     array{key: string, title: string|null, html: string, image_id: int|null, variant: string}|null,
     * }
     */
    private function descriptionSections(Trip $trip): array
    {
        $sections = $this->contentParser->sections($trip->description);
        $sectionImages = $trip->section_images;
        $galleryIds = $trip->images->modelKeys();

        $journeySection = null;
        $list = [];
        foreach ($sections as $index => $section) {
            $imageId = $index > 0 ? ($sectionImages[$section['key']] ?? null) : null;
            $section = [...$section, 'image_id' => in_array($imageId, $galleryIds, true) ? $imageId : null];

            if ($index > 0 && $section['key'] === $trip->journey_section) {
                $journeySection = [...$section, 'variant' => $trip->travel_mode['value']];
            } else {
                $list[] = $section;
            }
        }

        return [$list, $journeySection];
    }

    /**
     * The highlights ready for display: a highlight with a category gets the name of its icon. Without a category it
     * is null, and the page shows its neutral icon.
     *
     * @return list<array{title: string, description: string|null, category: string|null, icon: string|null}>
     */
    private function highlights(Trip $trip): array
    {
        return array_map(fn (array $highlight) => [
            'title' => $highlight['title'],
            'description' => $highlight['description'],
            'category' => $highlight['category']?->value,
            'icon' => $highlight['category']?->icon(),
        ], $trip->highlights ?? []);
    }

    /**
     * The published testimonials of the trip in their order, ready for display (see Testimonial::toDisplay()).
     * Without published testimonials the list is empty and the section is not shown.
     *
     * @return list<array<string, mixed>>
     */
    private function testimonials(Trip $trip): array
    {
        return $trip->testimonials()->forDisplay()->get()
            ->map(fn (Testimonial $testimonial) => $testimonial->toDisplay())
            ->all();
    }

    /**
     * The frequently asked questions of the trip in their order, with only what the page shows. Without questions the
     * list is empty and the section is not shown.
     *
     * @return list<array{id: int, question: string, answer: string}>
     */
    private function faqs(Trip $trip): array
    {
        return $trip->faqs
            ->map(fn (Faq $faq) => [
                'id' => $faq->id,
                'question' => $faq->question,
                'answer' => $faq->answer,
            ])
            ->values()
            ->all();
    }

    /**
     * The "past deze reis bij je" block ready for display: the texts of the points of each kind in their order. Null
     * when the block is switched off.
     *
     * @return array{fits: list<string>, doesNotFit: list<string>}|null
     */
    private function fitPoints(Trip $trip): ?array
    {
        if (! $trip->show_fit_points) {
            return null;
        }

        return [
            'fits' => $trip->fitting_points->pluck('text')->values()->all(),
            'doesNotFit' => $trip->less_fitting_points->pluck('text')->values()->all(),
        ];
    }

    /**
     * The "praktisch in" blocks: per destination of the trip the facts of its own or, for a region, those of its
     * country (see Destination::practicalFactsSource()), once per destination they come from. The link goes along
     * only when that destination has a published page, so the page never shows a dead link.
     *
     * @return list<array{name: string, facts: list<array{label: string, value: string}>, pageUrl: string|null}>
     */
    private function practical(Trip $trip): array
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, Destination> $destinations */
        $destinations = $trip->destinations;

        return $destinations
            ->map(fn (Destination $destination) => $destination->practicalFactsSource())
            ->filter()
            ->unique('id')
            ->map(fn (Destination $source) => [
                'name' => $source->region ?? $source->name,
                'facts' => $source->practical_facts,
                'pageUrl' => $source->page_published && $source->page_url ? $source->page_url : null,
            ])
            ->values()
            ->all();
    }

    /**
     * The published stories that go with the trip, newest first, with only what a story card shows: the body of
     * every story would otherwise go along.
     *
     * @return list<array{id: int, slug: string, title: string, excerpt: string|null, published_at: string|null, hero_image: \App\Models\Image|null}>
     */
    private function stories(Trip $trip): array
    {
        return $trip->blogPosts()->published()->with('heroImage')->latest('published_at')->get()
            ->map(fn (BlogPost $post) => [
                'id' => $post->id,
                'slug' => $post->slug,
                'title' => $post->title,
                'excerpt' => $post->excerpt,
                'published_at' => $post->published_at?->toIso8601String(),
                'hero_image' => $post->heroImage,
            ])
            ->all();
    }
}
