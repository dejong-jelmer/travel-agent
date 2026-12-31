<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

/**
 * Validates what a quote tells the customer besides the price, which comes from the calculation.
 */
class QuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    /**
     * With a request the name of the customer stays there, so it is deleted together with the request.
     */
    protected function prepareForValidation(): void
    {
        if ($this->route('price_calculation')->trip_request_id) {
            $this->merge(['customer_name' => null]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['nullable', 'string', 'max:255'],
            'trip_name' => ['required', 'string', 'max:255'],
            'departure_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'return_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:departure_date'],
            'inclusions' => ['required', 'string', 'max:5000'],
            'valid_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:departure_date'],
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
            'customer_name' => __('price_calculation.quote_validation.customer_name'),
            'trip_name' => __('price_calculation.quote_validation.trip_name'),
            'departure_date' => __('price_calculation.quote_validation.departure_date'),
            'return_date' => __('price_calculation.quote_validation.return_date'),
            'inclusions' => __('price_calculation.quote_validation.inclusions'),
            'valid_until' => __('price_calculation.quote_validation.valid_until'),
        ];
    }
}
