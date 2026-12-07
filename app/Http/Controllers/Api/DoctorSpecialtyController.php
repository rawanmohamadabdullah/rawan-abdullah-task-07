<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DoctorSpecialtiesRequest;
use App\Http\Resources\DoctorResource;
use App\Models\DoctorProfile;
use App\Services\DoctorScheduleService;
use App\Traits\ApiResponse;


class DoctorSpecialtyController extends Controller
{
    use ApiResponse;

    public function update(DoctorSpecialtiesRequest $request, DoctorProfile $doctor, DoctorScheduleService $service)
    {
        $specialtyIds = array_map('intval', $request->validated('specialty_ids'));

        // Do not remove a specialty that has upcoming appointments with this doctor.
        $conflicts = $service->specialtyConflicts($doctor, $specialtyIds);

        if ($conflicts) {
            return $this->error(
                'The change conflicts with existing upcoming appointments.',
                409,
                ['appointments' => $conflicts]
            );
        }

        $doctor->specialties()->sync($specialtyIds);

        $doctor->load(['user', 'specialties', 'workingHours']);

        return $this->success((new DoctorResource($doctor))->resolve(), 'Doctor specialties updated successfully.');
    }
}
