<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Trip\ItemType;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasPageMetadata;
use App\Http\Requests\QuoteRequest;
use App\Models\PriceCalculation;
use App\Models\Trip;
use App\Services\QuotePdfService;
use App\Services\TripItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The quote of a saved calculation: the page to complete it on and the PDF, which the admin mails to the customer.
 */
class QuoteController extends Controller
{
    use HasPageMetadata;

    private const DEFAULT_VALIDITY_DAYS = 14;

    /**
     * Until a quote is saved, the page starts with what the trip tells.
     */
    public function edit(PriceCalculation $priceCalculation): Response
    {
        return Inertia::render('Admin/PriceCalculations/Quote', [
            'calculation' => [
                'id' => $priceCalculation->id,
                'title' => $priceCalculation->title,
                'travelers' => $priceCalculation->adults + $priceCalculation->children,
                'price' => $priceCalculation->display_price,
                'price_per_person' => $priceCalculation->price_per_person,
            ],
            'tripRequest' => $priceCalculation->tripRequest?->only(['id', 'name']),
            'quote' => [
                'customer_name' => $priceCalculation->customer_name,
                'trip_name' => $priceCalculation->trip_name ?? $priceCalculation->trip?->name,
                'departure_date' => $priceCalculation->departure_date?->toDateString(),
                'return_date' => $priceCalculation->return_date?->toDateString(),
                // In Dutch like the quote, whatever language the admin works in. Without a trip these are the items
                // that every trip includes.
                'inclusions' => $priceCalculation->inclusions ?? implode("\n",
                    TripItemService::forDisplay($priceCalculation->trip ?? new Trip, 'nl')[ItemType::Inclusion->value]),
                'valid_until' => ($priceCalculation->valid_until ?? today()->addDays(self::DEFAULT_VALIDITY_DAYS))->toDateString(),
            ],
            // The booking there is already, and why none can be made; null until the quote is saved
            'booking' => $priceCalculation->valid_until === null ? null : [
                'id' => $priceCalculation->existingBooking()?->id,
                'refusal' => $priceCalculation->refusalToBook(),
            ],
            'title' => $this->pageTitle('price_calculation.title_quote'),
        ]);
    }

    public function update(QuoteRequest $request, PriceCalculation $priceCalculation): RedirectResponse
    {
        $priceCalculation->update($request->validated());

        return redirect()->route('admin.price-calculations.quote.edit', $priceCalculation)
            ->with('success', __('price_calculation.quote_saved'));
    }

    public function pdf(PriceCalculation $priceCalculation, QuotePdfService $quotePdf): HttpResponse
    {
        abort_if($priceCalculation->valid_until === null, 404);

        return $quotePdf->make($priceCalculation)->download($quotePdf->filename($priceCalculation));
    }
}
