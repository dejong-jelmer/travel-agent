<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasPageMetadata;
use App\Http\Requests\DataTableRequest;
use App\Http\Requests\PriceCalculationRequest;
use App\Models\PriceCalculation;
use App\Models\Trip;
use App\Models\TripRequest;
use App\Services\BookingPriceDefaults;
use App\Services\DataTableService;
use App\Services\FeesAndFundsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The price step of the booking wizard on its own page. It calculates in the browser; saving a calculation is optional.
 */
class PriceCalculationController extends Controller
{
    use HasPageMetadata;

    public function __construct(
        private BookingPriceDefaults $priceDefaults,
        private DataTableService $dataTableService,
        private FeesAndFundsService $feesAndFunds,
    ) {}

    public function index(DataTableRequest $request): Response
    {
        /** @var LengthAwarePaginator<int, PriceCalculation> $calculations */
        $calculations = $this->dataTableService
            ->applyFilters(PriceCalculation::with(['trip:id,name', 'tripRequest:id,name']), $request)
            ->paginate()
            ->withQueryString();

        return Inertia::render('Admin/PriceCalculations/Index', [
            'calculations' => $calculations->through(fn (PriceCalculation $calculation) => [
                'id' => $calculation->id,
                'title' => $calculation->title,
                'trip' => $calculation->trip?->name,
                'request' => $calculation->tripRequest?->name,
                'travelers' => $calculation->adults + $calculation->children,
                'price' => $calculation->display_price,
                'updated_at' => $calculation->updated_at_formatted,
            ]),
            'totalCalculations' => PriceCalculation::count(),
            'filters' => $this->dataTableService->getSortFilters([]),
            'title' => $this->pageTitle('price_calculation.title_index'),
        ]);
    }

    /**
     * An empty calculator, or one for a request, with what the request tells filled in.
     */
    public function create(Request $request): Response
    {
        $tripRequest = $request->filled('trip_request')
            ? TripRequest::findOrFail($request->integer('trip_request'))
            : null;

        return Inertia::render('Admin/PriceCalculator', [
            ...$this->calculatorProps($tripRequest?->id),
            'fromRequest' => $tripRequest?->only(['id', 'trip_id', 'travelers_count']),
            'title' => $this->pageTitle('booking.title_price_calculator'),
        ]);
    }

    public function store(PriceCalculationRequest $request): RedirectResponse
    {
        $calculation = PriceCalculation::create([
            ...$request->calculation(),
            // Snapshot the current settings so later changes leave this calculation untouched
            'fees_and_funds' => $this->feesAndFunds->asCents(),
        ]);

        return $this->redirectToSaved($calculation);
    }

    public function edit(PriceCalculation $priceCalculation): Response
    {
        return Inertia::render('Admin/PriceCalculator', [
            ...$this->calculatorProps($priceCalculation->trip_request_id),
            'savedCalculation' => $priceCalculation,
            // As they were when the calculation was made, not what the settings say today
            'fees_and_funds' => $priceCalculation->fees_and_funds,
            'title' => $this->pageTitle('price_calculation.title_edit'),
        ]);
    }

    public function update(PriceCalculationRequest $request, PriceCalculation $priceCalculation): RedirectResponse
    {
        $priceCalculation->update($request->calculation());

        return $this->redirectToSaved($priceCalculation);
    }

    public function destroy(PriceCalculation $priceCalculation): RedirectResponse
    {
        $priceCalculation->delete();

        return redirect()->route('admin.price-calculations.index')
            ->with('success', __('price_calculation.deleted', ['title' => $priceCalculation->title]));
    }

    /**
     * The props the calculator needs for a new and a saved calculation alike.
     *
     * @param  int|null  $tripRequestId  The request the calculation is for, offered whatever its status
     * @return array<string, mixed>
     */
    private function calculatorProps(?int $tripRequestId): array
    {
        $tripNames = Trip::orderBy('name')->pluck('name', 'id');

        return [
            ...$this->priceDefaults->asProps(),
            // Ids as strings, the value type of the select
            'tripOptions' => $tripNames
                ->map(fn (string $name, int $id) => ['id' => (string) $id, 'name' => $name])
                ->values(),
            'requestOptions' => TripRequest::where(fn ($requests) => $requests->open()->orWhere('id', $tripRequestId))
                ->latest()
                ->get()
                ->map(fn (TripRequest $tripRequest) => [
                    'id' => (string) $tripRequest->id,
                    // Only the name of the customer when the trip is deleted
                    'name' => implode(' – ', array_filter([$tripRequest->name, $tripNames->get($tripRequest->trip_id)])),
                ]),
        ];
    }

    private function redirectToSaved(PriceCalculation $calculation): RedirectResponse
    {
        return redirect()->route('admin.price-calculations.edit', $calculation)
            ->with('success', __('price_calculation.saved', ['title' => $calculation->title]));
    }
}
