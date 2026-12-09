<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\User;
use App\Services\AppointmentService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// The appointments for reception and manager
class AppointmentController extends Controller
{
    use ApiResponse;

    // All appointments
    
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['sometimes', Rule::enum(AppointmentStatus::class)],
            'doctor_id' => ['sometimes', 'integer'],
            'patient_id' => ['sometimes', 'integer'],
            'date' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        $query = Appointment::with(['doctorProfile.user', 'specialty', 'patient']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('doctor_id')) {
            $query->where('doctor_profile_id', $request->input('doctor_id'));
        }

        if ($request->filled('patient_id')) {
            $query->where('patient_id', $request->input('patient_id'));
        }

        if ($request->filled('date')) {
            $query->whereDate('start_at', $request->input('date'));
        }

        $appointments = $query->orderByDesc('start_at')->paginate($this->perPage($request));

        return $this->paginated(
            $appointments,
            AppointmentResource::collection($appointments->getCollection())->resolve(),
            'Appointments list.'
        );
    }

    // Book an appointment for any patient
    public function store(StoreAppointmentRequest $request, AppointmentService $service)
    {
        // the id must belong to a patient, not to a staff member
        $patient = User::role('patient', 'api')->where('id', $request->input('patient_id'))->first();

        if (! $patient || ! $patient->is_active) {
            return $this->error('The selected patient is not available.', 422);
        }

        $doctor = DoctorProfile::with('user')->find($request->input('doctor_id'));
        $start = Carbon::parse($request->input('start_at'));

        // The restriction of the patient is not checked here (rule 14).
        // A booking made by the staff is confirmed directly.
        $appointment = $service->book(
            $patient,
            $doctor,
            $request->input('specialty_id'),
            $start,
            $request->user(),
            AppointmentStatus::Confirmed
        );

        $appointment->load(['doctorProfile.user', 'specialty', 'patient']);

        return $this->success((new AppointmentResource($appointment))->resolve(), 'Appointment booked successfully.', 201);
    }

    // Cancel any appointment at any time
    public function cancel(Request $request, Appointment $appointment, AppointmentService $service)
    {
        $service->cancel($appointment, $request->user(), false);

        $appointment->load(['doctorProfile.user', 'specialty', 'patient']);

        return $this->success((new AppointmentResource($appointment))->resolve(), 'Appointment cancelled successfully.');
    }
}
