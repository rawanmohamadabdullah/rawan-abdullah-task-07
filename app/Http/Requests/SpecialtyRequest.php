<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Used for both create and update of a specialty.
 */
class SpecialtyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // On update, route('specialty') is the specialty being edited, so it may keep its name.
            'name' => ['required', 'string', 'max:100', Rule::unique('specialties', 'name')->ignore($this->route('specialty'))],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
