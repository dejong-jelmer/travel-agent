<?php

namespace App\Http\Requests;

use App\Models\Trip;
use App\Models\TripRequest;
use App\Services\Validation\BookingValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Validates a calculation of the price calculator for both saving it as a new one and updating it.
 */
class PriceCalculationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    /**
     * In the order of the page, which scrolls to the field of the first error.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'adults' => ['required', 'integer', 'between:1,500'],
            'children' => ['required', 'integer', 'between:0,500'],
            ...BookingValidationRules::costItems(),
            // The quantity follows the number of travelers, which can be higher here than on a booking
            'cost_items.*.quantity' => ['required', 'integer', 'between:1,1000'],
            'cost_items.*.has_own_quantity' => ['sometimes', 'boolean'],
            'eu_percentage' => ['required', 'numeric', 'between:0,100'],
            'title' => ['required', 'string', 'max:255'],
            'trip_id' => ['nullable', 'integer', Rule::exists(Trip::class, 'id')],
            'trip_request_id' => ['nullable', 'integer', Rule::exists(TripRequest::class, 'id')],
        ];
    }

    /**
     * One message per field, whatever is wrong with it.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'adults' => __('price_calculation.validation.adults'),
            'children' => __('price_calculation.validation.children'),
            'cost_items.*.label' => __('price_calculation.validation.label'),
            'cost_items.*.amount_per_person' => __('price_calculation.validation.amount'),
            'cost_items.*.quantity' => __('price_calculation.validation.quantity'),
            'margin_percentage' => __('price_calculation.validation.margin_percentage'),
            'margin_amount' => __('price_calculation.validation.amount'),
            'fee_per_person' => __('price_calculation.validation.amount'),
            'final_price' => __('price_calculation.validation.amount'),
            'eu_percentage' => __('price_calculation.validation.eu_percentage'),
            'title' => __('price_calculation.validation.title'),
            'trip_id' => __('price_calculation.validation.trip'),
            'trip_request_id' => __('price_calculation.validation.trip_request'),
        ];
    }

    /**
     * The validated calculation as the columns of PriceCalculation.
     *
     * @return array<string, mixed>
     */
    public function calculation(): array
    {
        $validated = $this->validated();

        return [
            ...Arr::except($validated, 'margin_percentage'),
            'margin_basis_points' => (int) round($validated['margin_percentage'] * 100),
            'cost_items' => array_map(fn (array $item) => [
                'category' => $item['category'],
                'label' => $item['label'],
                'amount_per_person' => (int) $item['amount_per_person'],
                'quantity' => (int) $item['quantity'],
                'outside_margin' => (bool) ($item['outside_margin'] ?? false),
                'has_own_quantity' => (bool) ($item['has_own_quantity'] ?? false),
            ], array_values($validated['cost_items'])),
        ];
    }
}
