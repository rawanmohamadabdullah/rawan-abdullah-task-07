<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMyAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Services\AppointmentService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// The appointments of the logged in patient
class MyAppointmentController extends Controller
{
    use ApiResponse;

    // Upcoming and old appointments. Optional: ?status=confirmed  ?period=upcoming or past  ?per_page=20
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['sometimes', Rule::enum(AppointmentStatus::class)],
            'period' => ['sometimes', 'in:upcoming,past'],
        ]);

        // with() loads the doctor, the specialty and the medical record together,
        // so we do not run a new query for every appointment
        $query = Appointment::where('patient_id', $request->user()->id)
            ->with(['doctorProfile.user', 'specialty', 'medicalRecord']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->input('period') === 'upcoming') {
            $query->where('start_at', '>=', now());
        }

        if ($request->input('period') === 'past') {
            $query->where('start_at', '<', now());
        }

        $appointments = $query->orderByDesc('start_at')->paginate($this->perPage($request));

        return $this->paginated(
            $appointments,
            AppointmentResource::collection($appointments->getCollection())->resolve(),
            'Your appointments.'
        );
    }

    // The patient books for himself
    public function store(StoreMyAppointmentRequest $request, AppointmentService $service)
    {
        $patient = $request->user();

        // only a patient can book for himself
        if (! $patient->hasRole('patient')) {
            return $this->error('You are not allowed to access this resource.', 403);
        }

        // rule 13: a restricted patient must call the clinic
        if ($patient->booking_restricted_until && $patient->booking_restricted_until->isFuture()) {
            return $this->error(
                'Your online booking is restricted until '.$patient->booking_restricted_until->format('Y-m-d H:i').'. Please contact the clinic.',
                403
            );
        }

        $doctor = DoctorProfile::with('user')->find($request->input('doctor_id'));
        $start = Carbon::parse($request->input('start_at'));

        // the appointment of the patient starts as pending
        $appointment = $service->book(
            $patient,
            $doctor,
            $request->input('specialty_id'),
            $start,
            $patient,
            AppointmentStatus::Pending
        );

        $appointment->load(['doctorProfile.user', 'specialty']);

        return $this->success((new AppointmentResource($appointment))->resolve(), 'Appointment booked successfully.', 201);
    }

    // The patient cancels his own appointment
    public function cancel(Request $request, Appointment $appointment, AppointmentService $service)
    {
        // the policy checks that the appointment is his
        if (! $request->user()->can('cancel', $appointment)) {
            return $this->error('You are not allowed to access this resource.', 403);
        }

        $service->cancel($appointment, $request->user(), true);

        $appointment->load(['doctorProfile.user', 'specialty']);

        return $this->success((new AppointmentResource($appointment))->resolve(), 'Appointment cancelled successfully.');
    }
}
