<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// The patient books for himself
class StoreMyAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', 'exists:doctor_profiles,id'],
            'specialty_id' => ['required', 'integer', 'exists:specialties,id'],
            // example: 2026-12-20 10:30
            'start_at' => ['required', 'date_format:Y-m-d H:i'],
        ];
    }
}
