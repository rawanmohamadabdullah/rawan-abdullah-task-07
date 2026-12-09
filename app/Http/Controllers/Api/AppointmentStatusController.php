<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\AppointmentService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

// The status changes of an appointment (every change is checked by the service)
class AppointmentStatusController extends Controller
{
    use ApiResponse;

    // pending -> confirmed
    public function confirm(Appointment $appointment, AppointmentService $service)
    {
        $service->changeStatus($appointment, AppointmentStatus::Confirmed);

        return $this->done($appointment, 'Appointment confirmed successfully.');
    }

    // confirmed -> arrived
    public function arrive(Appointment $appointment, AppointmentService $service)
    {
        $service->changeStatus($appointment, AppointmentStatus::Arrived);

        return $this->done($appointment, 'The arrival of the patient was recorded.');
    }

    // confirmed -> no_show
    public function noShow(Appointment $appointment, AppointmentService $service)
    {
        $service->markNoShow($appointment);

        return $this->done($appointment, 'The absence of the patient was recorded.');
    }

    // arrived -> completed (only the doctor of the appointment)
    public function complete(Request $request, Appointment $appointment, AppointmentService $service)
    {
        if (! $request->user()->can('complete', $appointment)) {
            return $this->error('Only the assigned doctor can complete this appointment.', 403);
        }

        $service->complete($appointment);

        return $this->done($appointment, 'Appointment completed successfully.');
    }

    // the same response for all the changes
    private function done(Appointment $appointment, $message)
    {
        $appointment->load(['doctorProfile.user', 'specialty', 'patient']);

        return $this->success((new AppointmentResource($appointment))->resolve(), $message);
    }
}
