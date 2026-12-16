<?php

namespace App\Http\Requests;

use App\Models\SleepingOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class SleepingOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    /**
     * A label, a value for every row of the comparison and an optional note.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:'.SleepingOption::MAX_LABEL_LENGTH],
            ...collect(SleepingOption::COMPARISON_FIELDS)
                ->mapWithKeys(fn (string $field) => [$field => ['required', 'string', 'max:'.SleepingOption::MAX_VALUE_LENGTH]])
                ->all(),
            'note' => ['nullable', 'string', 'max:'.SleepingOption::MAX_NOTE_LENGTH],
        ];
    }
}
