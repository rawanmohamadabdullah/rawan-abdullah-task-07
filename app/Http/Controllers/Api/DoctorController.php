<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDoctorRequest;
use App\Http\Requests\UpdateDoctorRequest;
use App\Http\Resources\DoctorResource;
use App\Models\DoctorProfile;
use App\Models\User;
use App\Services\DoctorScheduleService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class DoctorController extends Controller
{
    use ApiResponse;

    //All doctors
    public function index(Request $request)
    {
        $query = DoctorProfile::with(['user', 'specialties']);

        if ($request->filled('specialty_id')) {
            $query->whereHas('specialties', fn ($q) => $q->where('specialties.id', $request->input('specialty_id')));
        }

        if ($request->filled('search')) {
            $query->whereHas('user', fn ($q) => $q->where('name', 'like', '%'.$request->input('search').'%'));
        }

        // Only users who manage doctors can see disabled doctors.
        if (! $request->user()->can('doctors.manage')) {
            $query->whereHas('user', fn ($q) => $q->where('is_active', true));
        }

        $doctors = $query->orderBy('id')->paginate($this->perPage($request));

        return $this->paginated(
            $doctors,
            DoctorResource::collection($doctors->getCollection())->resolve(),
            'Doctors list.'
        );
    }

    // One doctor with specialties and weekly working hours.

    public function show(Request $request, DoctorProfile $doctor)
    {
        $doctor->load(['user', 'specialties', 'workingHours']);

        if (! $doctor->user->is_active && ! $request->user()->can('doctors.manage')) {
            return $this->error('The requested resource was not found.', 404);
        }

        return $this->success((new DoctorResource($doctor))->resolve(), 'Doctor details.');
    }

    /**
     * Create a doctor account with its profile.
     * Specialties and working hours are added with their own endpoints.
     */
    public function store(StoreDoctorRequest $request)
    {
        // One transaction: if something fails, no half-created doctor stays in the database.
        $doctor = DB::transaction(function () use ($request) {
            $validated=$request->validated();
            $user = User::create([$validated]);

            $user->assignRole('doctor');

            return DoctorProfile::create([
                'user_id' => $user->id,
                'appointment_duration_minutes' => (int) $request->input('appointment_duration_minutes'),
            ]);
        });

        $doctor->load(['user', 'specialties', 'workingHours']);

        return $this->success((new DoctorResource($doctor))->resolve(), 'Doctor created successfully.', 201);
    }

    // Update the doctor account, the appointment duration, or the active status.

    public function update(UpdateDoctorRequest $request, DoctorProfile $doctor, DoctorScheduleService $service)
    {
        $data = $request->validated();
        $user = $doctor->user;

        // A doctor with upcoming appointments cannot be disabled.
        $isDisabling = array_key_exists('is_active', $data) && ! $data['is_active'] && $user->is_active;

        if ($isDisabling && $service->hasUpcomingAppointments($doctor)) {
            return $this->error('The doctor has upcoming appointments. Cancel or reassign them first.', 409);
        }

        // A new duration must still fit the appointments that are already booked.
        $newDuration = isset($data['appointment_duration_minutes']) ? (int) $data['appointment_duration_minutes'] : null;

        if ($newDuration !== null && $newDuration !== (int) $doctor->appointment_duration_minutes) {
            $doctor->load('workingHours');
            $conflicts = $service->scheduleConflicts($doctor, $service->currentSchedule($doctor), $newDuration);

            if ($conflicts) {
                return $this->error(
                    'The new duration conflicts with existing upcoming appointments.',
                    409,
                    ['appointments' => $conflicts]
                );
            }
        }

        DB::transaction(function () use ($data, $user, $doctor, $newDuration) {
            $user->update(Arr::only($data, ['name', 'email', 'phone', 'is_active']));

            if ($newDuration !== null) {
                $doctor->update(['appointment_duration_minutes' => $newDuration]);
            }
        });

        $doctor->load(['user', 'specialties', 'workingHours']);

        return $this->success((new DoctorResource($doctor))->resolve(), 'Doctor updated successfully.');
    }

    //Delete a doctor who never had any appointment. Others must be disabled instead.

    public function destroy(DoctorProfile $doctor)
    {
        if ($doctor->appointments()->exists()) {
            return $this->error('A doctor with appointment history cannot be deleted. Disable the account instead.', 409);
        }

        DB::transaction(function () use ($doctor) {
            $user = $doctor->user;

            // The profile first, because it points to the user.
            $doctor->delete();
            $user->delete();
        });

        return $this->success(null, 'Doctor deleted successfully.');
    }
}
