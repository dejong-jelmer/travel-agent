<?php

namespace App\Http\Controllers;

use App\DTO\BreadcrumbTrail;
use App\Enums\Destination\TravelInfo;
use App\Enums\Trip\ItemType;
use App\Enums\Trip\PracticalInfo;
use App\Http\Controllers\Traits\HasPageMetadata;
use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Testimonial;
use App\Models\Trip;
use App\Services\CountryService;
use App\Services\DepartureListing;
use App\Services\ItineraryService;
use App\Services\OgImageService;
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
        $trip->load(['heroImage', 'images', 'destinations', 'itineraries', 'itineraries.image', 'items', 'faqs', 'fitPoints', 'prices', 'visibleDepartures']);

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
            // The description is only sent split into sections, the highlights, their heading, the itinerary, the
            // questions, the items and the fit points only ready for display, so none of them goes along twice
            'trip' => $trip->makeHidden(['description', 'highlights', 'highlights_title', 'itineraries', 'faqs', 'items', 'fitPoints', 'show_fit_points', 'fit_closing_line', 'visibleDepartures'])->append(['type_display', 'format_display']),
            // The departures of a group trip that can still be requested; empty for an individual trip
            'departures' => $departures,
            'departureFees' => $this->departures->feesPerBooking(),
            'descriptionSections' => $this->descriptionSections($trip),
            'highlights' => $this->highlights($trip),
            // Always filled: the trip's own heading or the default one
            'highlightsHeading' => $trip->highlights_heading,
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
            'practicalSections' => PracticalInfo::labels(),
            'travelInfoSections' => TravelInfo::labels(),
            'breadcrumbs' => $breadcrumbs->toArray(),
            'seo' => $seo,
        ]);
    }

    /**
     * Split the description into sections and give each a variant: the journey section is shown dark, all others
     * light. The first section opens the page in the top card and always stays light, as does every section when
     * the stored key no longer matches a title.
     *
     * Every section after the first also gets the id of the gallery image shown next to it, or null without one.
     *
     * @return list<array{key: string, title: string|null, html: string, variant: 'light'|'dark', image_id: int|null}>
     */
    private function descriptionSections(Trip $trip): array
    {
        $sections = $this->contentParser->sections($trip->description);
        $sectionImages = $trip->section_images;
        $galleryIds = $trip->images->modelKeys();

        return array_map(function (array $section, int $index) use ($trip, $sectionImages, $galleryIds) {
            $imageId = $index > 0 ? ($sectionImages[$section['key']] ?? null) : null;

            return [
                ...$section,
                'variant' => $index > 0 && $section['key'] === $trip->journey_section ? 'dark' : 'light',
                'image_id' => in_array($imageId, $galleryIds, true) ? $imageId : null,
            ];
        }, $sections, array_keys($sections));
    }

    /**
     * The highlights ready for display: a highlight with a category gets the name of its icon and the label shown
     * above the title, its own label or else the default label of the category. Without a category both are null.
     *
     * @return list<array{title: string, description: string|null, category: string|null, icon: string|null, label: string|null}>
     */
    private function highlights(Trip $trip): array
    {
        return array_map(fn (array $highlight) => [
            'title' => $highlight['title'],
            'description' => $highlight['description'],
            'category' => $highlight['category']?->value,
            'icon' => $highlight['category']?->icon(),
            'label' => $highlight['category'] ? ($highlight['label'] ?? $highlight['category']->label()) : null,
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
     * The "past deze reis bij je" block ready for display: the texts of the points of each kind in their order, and
     * the closing line. Null when the block is switched off.
     *
     * @return array{fits: list<string>, doesNotFit: list<string>, closingLine: string}|null
     */
    private function fitPoints(Trip $trip): ?array
    {
        if (! $trip->show_fit_points) {
            return null;
        }

        return [
            'fits' => $trip->fitting_points->pluck('text')->values()->all(),
            'doesNotFit' => $trip->less_fitting_points->pluck('text')->values()->all(),
            'closingLine' => $trip->fit_closing,
        ];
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
