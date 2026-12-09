<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Reception or manager books for a patient
class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', 'exists:users,id'],
            'doctor_id' => ['required', 'integer', 'exists:doctor_profiles,id'],
            'specialty_id' => ['required', 'integer', 'exists:specialties,id'],
            'start_at' => ['required', 'date_format:Y-m-d H:i'],
        ];
    }
}
