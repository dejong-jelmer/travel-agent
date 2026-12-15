<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ImageRelation;
use App\Enums\Transport;
use App\Enums\Trip\FitKind;
use App\Enums\Trip\HeroFocus;
use App\Enums\Trip\HighlightCategory;
use App\Enums\Trip\ItemType;
use App\Enums\Trip\KeyFactIcon;
use App\Enums\Trip\PracticalInfo;
use App\Enums\Trip\PriceLabel;
use App\Enums\Trip\TripFormat;
use App\Enums\Trip\TripType;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasPageMetadata;
use App\Http\Requests\CreateTripRequest;
use App\Http\Requests\DataTableRequest;
use App\Http\Requests\TripDescriptionSectionsRequest;
use App\Http\Requests\UpdateTripRequest;
use App\Models\Destination;
use App\Models\Trip;
use App\Services\DataTableService;
use App\Services\SlugService;
use App\Services\TripContentParser;
use App\Services\TripItemService;
use App\Support\MoneyHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TripController extends Controller
{
    use HasPageMetadata;

    public function __construct(
        private DataTableService $dataTableService,
        private TripItemService $tripItemService,
        private TripContentParser $contentParser
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(DataTableRequest $request): Response
    {
        $trips = $this->dataTableService
            ->applyFilters(Trip::with(['destinations', 'itineraries', 'heroImage']), $request, Trip::filters())
            ->paginate()
            ->withQueryString();

        return Inertia::render('Admin/Trip/Index', [
            'trips' => $trips,
            'totalTrips' => Trip::count(),
            'filters' => $this->dataTableService->getSortFilters(Trip::filters()),
            'title' => $this->pageTitle('trip.title_index'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('Admin/Trip/Create', [
            'destinations' => Destination::all(),
            'typeOptions' => ItemType::options(),
            'transportOptions' => Transport::options(),
            'priceLabelOptions' => PriceLabel::options(),
            'keyFactIconOptions' => KeyFactIcon::options(),
            'highlightCategoryOptions' => HighlightCategory::options(),
            'highlightsHeadingDefault' => Trip::defaultHighlightsHeading(),
            'fitClosingLineDefault' => Trip::defaultFitClosingLine(),
            'heroFocusOptions' => HeroFocus::options(),
            'tripTypeOptions' => TripType::options(),
            'tripFormatOptions' => TripFormat::options(),
            'practicalSections' => PracticalInfo::labels(),
            'title' => $this->pageTitle('trip.title_create'),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CreateTripRequest $request): RedirectResponse
    {
        $trip = new Trip;

        $validatedFiles = $request->safe()->only(['heroImage', 'images']);
        $validatedFields = $request->safe()->except(['heroImage', 'hero_image_alt', 'images']);
        $destinations = $request->safe()->destinations ?? [];

        $trip->fill(
            array_merge(
                ['slug' => SlugService::generateUniqueFor(Trip::class, $validatedFields['name'])],
                $validatedFields
            )
        );

        $trip->save();
        $trip->syncImages($validatedFiles['heroImage'], ImageRelation::HeroImage, true);
        $trip->setImageAlt(ImageRelation::HeroImage, $request->safe()->input('hero_image_alt'));
        $trip->syncImages($validatedFiles['images'], ImageRelation::Images);

        if (count($destinations)) {
            $trip->destinations()->sync($destinations);
        }

        DB::transaction(function () use ($trip, $request) {
            // Sync trip items
            $this->tripItemService->syncTripItems($trip, $request->input('items'));

            $this->syncFaqs($trip, $request->validated('faqs', []));

            $this->syncFitPoints($trip, $request->validated('fit_points', []));

            // Sync trip prices
            $this->syncPrices($trip, $request->input('prices', []));
        });

        return redirect()->route('admin.trips.show', $trip)->with('success', __('trip.created'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Trip $trip): Response
    {
        return Inertia::render('Admin/Trip/Show', [
            'trip' => $trip->load(['heroImage', 'images', 'destinations', 'itineraries', 'items', 'prices'])->append('highlights_heading'),
            'tripItems' => $this->tripItemService::aggregate($trip),
            'priceLabelOptions' => PriceLabel::options(),
            'practicalSections' => PracticalInfo::labels(),
            'title' => $this->pageTitle('trip.title_show'),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Trip $trip): Response
    {
        return Inertia::render('Admin/Trip/Edit', [
            'trip' => $trip->load(['heroImage', 'images', 'destinations', 'items', 'faqs', 'fitPoints', 'prices']),
            'destinations' => Destination::all(),
            'typeOptions' => ItemType::options(),
            'transportOptions' => Transport::options(),
            'priceLabelOptions' => PriceLabel::options(),
            'keyFactIconOptions' => KeyFactIcon::options(),
            'highlightCategoryOptions' => HighlightCategory::options(),
            'highlightsHeadingDefault' => Trip::defaultHighlightsHeading(),
            'fitClosingLineDefault' => Trip::defaultFitClosingLine(),
            'heroFocusOptions' => HeroFocus::options(),
            'tripTypeOptions' => TripType::options(),
            'tripFormatOptions' => TripFormat::options(),
            'formatLocked' => $trip->hasLockedFormat(),
            'journeySectionOptions' => $this->journeySectionOptions($trip->description),
            'practicalSections' => PracticalInfo::labels(),
            'title' => $this->pageTitle('trip.title_edit'),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTripRequest $request, Trip $trip): RedirectResponse
    {
        $validatedFiles = $request->safe()->only(['heroImage', 'images']);
        $validatedFields = $request->safe()->except(['heroImage', 'hero_image_alt', 'images', 'destinations']);
        $destinations = $request->safe()->destinations ?? [];

        $trip->fill(
            array_merge(
                ['slug' => SlugService::generateUniqueFor(Trip::class, $validatedFields['name'], $trip->id)],
                $validatedFields
            )
        );
        $trip->save();

        // Sync heroImage (handles both existing paths and new uploads)
        if (isset($validatedFiles['heroImage'])) {
            $trip->syncImages($validatedFiles['heroImage'], ImageRelation::HeroImage, true);
        }
        $trip->setImageAlt(ImageRelation::HeroImage, $request->safe()->input('hero_image_alt'));

        // Sync images array (handles mix of existing paths and new uploads)
        if (isset($validatedFiles['images']) && is_array($validatedFiles['images'])) {
            $trip->syncImages($validatedFiles['images'], ImageRelation::Images);

            // A section photo that was removed from the gallery in this same save no longer exists
            $trip->update([
                'section_images' => array_intersect($trip->section_images, $trip->images()->pluck('id')->all()),
            ]);
        }

        if (count($destinations)) {
            $trip->destinations()->sync($destinations);
        }

        DB::transaction(function () use ($trip, $request) {
            // Sync trip items - delete all and recreate
            $trip->items()->delete();
            $this->tripItemService->syncTripItems($trip, $request->input('items'));

            $this->syncFaqs($trip, $request->validated('faqs', []));

            $this->syncFitPoints($trip, $request->validated('fit_points', []));

            // Sync trip prices
            $this->syncPrices($trip, $request->input('prices', []));
        });

        return redirect()->route('admin.trips.show', $trip)
            ->with('success', __('trip.updated'));
    }

    /**
     * Get the sections that can become the journey section for the description being edited.
     */
    public function descriptionSections(TripDescriptionSectionsRequest $request): JsonResponse
    {
        return response()->json($this->journeySectionOptions($request->validated('description')));
    }

    /**
     * Map the titled sections after the first one onto select options, keyed by the section key.
     *
     * @return list<array{id: string, name: string}>
     */
    private function journeySectionOptions(?string $description): array
    {
        return collect($this->contentParser->storySections($description))
            ->filter(fn (array $section) => $section['title'] !== null)
            ->map(fn (array $section) => ['id' => $section['key'], 'name' => $section['title']])
            ->values()
            ->all();
    }

    /**
     * Save the frequently asked questions in the submitted order: a row with an id updates that question, a row without
     * one adds a question, and the questions of the trip that were left out are deleted.
     *
     * @param  array<int, array{id?: int|string|null, question: string, answer: string}>  $faqs
     */
    private function syncFaqs(Trip $trip, array $faqs): void
    {
        $trip->faqs()->whereNotIn('id', array_filter(array_column($faqs, 'id'), fn ($id) => filled($id)))->delete();

        // Loaded once, so a question that did not change is not written at all. One deleted since the validation
        // gives a 404, as a missing model does elsewhere.
        $existing = $trip->faqs()->get();

        // Each row is keyed by its position in the form: sorted on those keys, the rows are in the submitted order
        ksort($faqs);

        foreach (array_values($faqs) as $index => $faq) {
            $attributes = [
                'question' => $faq['question'],
                'answer' => $faq['answer'],
                'order' => $index + 1,
            ];

            if (filled($faq['id'] ?? null)) {
                $existing->findOrFail($faq['id'])->update($attributes);
            } else {
                $trip->faqs()->create($attributes);
            }
        }
    }

    /**
     * Replace the points of the "past deze reis bij je" block with the submitted lists: per kind, the rows in the
     * submitted order. A point holds nothing but its text, so the points are recreated rather than updated.
     *
     * @param  array<string, array<int, array{text: string}>>  $points
     */
    private function syncFitPoints(Trip $trip, array $points): void
    {
        $trip->fitPoints()->delete();

        foreach (FitKind::cases() as $kind) {
            $rows = $points[$kind->value] ?? [];

            // Each row is keyed by its position in the form: sorted on those keys, the rows are in the submitted order
            ksort($rows);

            foreach (array_values($rows) as $index => $row) {
                $trip->fitPoints()->create([
                    'kind' => $kind,
                    'text' => $row['text'],
                    'order' => $index + 1,
                ]);
            }
        }
    }

    /**
     * Delete all existing prices for a trip and recreate them from the given array.
     *
     * @param  array<int, array{base_price_pp: numeric, single_supplement: numeric, valid_from: string, valid_until: string, label: string}>  $prices
     */
    private function syncPrices(Trip $trip, array $prices): void
    {
        $trip->prices()->delete();

        foreach ($prices as $price) {
            $trip->prices()->create([
                'base_price_pp' => MoneyHelper::toCents($price['base_price_pp']),
                'single_supplement' => MoneyHelper::toCents($price['single_supplement']),
                'valid_from' => $price['valid_from'],
                'valid_until' => $price['valid_until'],
                'label' => $price['label'],
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Trip $trip): RedirectResponse
    {
        Trip::destroy($trip->id);

        return redirect()->route('admin.trips.index')
            ->with('success', __('trip.deleted'));
    }
}
