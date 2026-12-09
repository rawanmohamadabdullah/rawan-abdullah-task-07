<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\MedicalRecordResource;
use App\Models\Appointment;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

// The patient reads the treatment details of his own appointment
class MyMedicalRecordController extends Controller
{
    use ApiResponse;

    public function show(Request $request, Appointment $appointment)
    {
        // rule 1: only his own appointment
        if (! $request->user()->can('viewMedicalRecord', $appointment)) {
            return $this->error('You are not allowed to access this resource.', 403);
        }

        // rule 23: only after the appointment is completed
        if ($appointment->status !== AppointmentStatus::Completed) {
            return $this->error('Treatment details are available after the appointment is completed.', 403);
        }

        $record = $appointment->medicalRecord;

        if (! $record) {
            return $this->error('The requested resource was not found.', 404);
        }

        return $this->success((new MedicalRecordResource($record))->resolve(), 'Medical record.');
    }
}
