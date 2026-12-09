<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DoctorAppointmentController extends Controller
{
    use ApiResponse;

    // The schedule of the logged in doctor.
    
    public function index(Request $request)
    {
        $doctor = $request->user()->doctorProfile;

        if (! $doctor) {
            return $this->error("You are not allowed to view this doctor's schedule.", 403);
        }

        $request->validate([
            'date' => ['sometimes', 'date_format:Y-m-d'],
            'status' => ['sometimes', Rule::enum(AppointmentStatus::class)],
        ]);

        $query = Appointment::where('doctor_profile_id', $doctor->id)
            ->with(['specialty', 'patient']);

        if ($request->filled('date')) {
            $query->whereDate('start_at', $request->input('date'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $appointments = $query->orderBy('start_at')->paginate($this->perPage($request));

        return $this->paginated(
            $appointments,
            AppointmentResource::collection($appointments->getCollection())->resolve(),
            'Your schedule.'
        );
    }
}
