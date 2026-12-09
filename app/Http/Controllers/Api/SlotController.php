<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SlotRequest;
use App\Models\DoctorProfile;
use App\Services\SlotService;
use App\Traits\ApiResponse;
use Carbon\Carbon;

class SlotController extends Controller
{
    use ApiResponse;

    // The free times of a doctor in one date. Example: /api/doctors/1/slots?date=2026-12-20&specialty_id=1
    public function index(SlotRequest $request, DoctorProfile $doctor, SlotService $slotService)
    {
        $doctor->load('user');

        if (! $doctor->user->is_active) {
            return $this->error('The selected doctor is not available.', 422);
        }

        // rule 10
        $hasSpecialty = $doctor->specialties()->where('specialties.id', $request->input('specialty_id'))->exists();

        if (! $hasSpecialty) {
            return $this->error('The selected doctor does not provide this specialty.', 422);
        }

        $date = Carbon::parse($request->input('date'));

        return $this->success([
            'doctor_id' => $doctor->id,
            'date' => $date->toDateString(),
            'duration_minutes' => (int) $doctor->appointment_duration_minutes,
            'slots' => $slotService->getAvailableSlots($doctor, $date),
        ], 'Available slots.');
    }
}
