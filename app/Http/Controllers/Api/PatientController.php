<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePatientRequest;
use App\Http\Resources\PatientResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    use ApiResponse;

    // All patients.

    public function index(Request $request)
    {
        $query = User::role('patient', 'api');

        if ($request->filled('search')) {
            $search = '%'.$request->input('search').'%';

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('phone', 'like', $search)
                    ->orWhere('email', 'like', $search);
            });
        }

        $patients = $query->orderBy('name')->paginate($this->perPage($request));

        return $this->paginated(
            $patients,
            PatientResource::collection($patients->getCollection())->resolve(),
            'Patients list.'
        );
    }

    // Reception registers a new patient (a patient who has no account)

    public function store(StorePatientRequest $request)
    {
        $validated = $request->validated();
        $patient = User::create($validated);

        $patient->assignRole('patient');

        return $this->success((new PatientResource($patient))->resolve(), 'Patient registered successfully.', 201);
    }

    //The manager removes the booking restriction of a patient.

    public function removeRestriction(User $patient)
    {
        // The id must belong to a patient, not to staff.
        if (! $patient->hasRole('patient')) {
            return $this->error('The requested resource was not found.', 404);
        }

        $isRestricted = $patient->booking_restricted_until !== null && $patient->booking_restricted_until->isFuture();

        if (! $isRestricted) {
            return $this->error('The patient is not currently restricted.', 422);
        }

        // restriction_reset_at makes the old no-shows to be ignored when counting again.
        $patient->update([
            'booking_restricted_until' => null,
            'restriction_reset_at' => now(),
        ]);

        return $this->success((new PatientResource($patient))->resolve(), 'The booking restriction was removed.');
    }
}
