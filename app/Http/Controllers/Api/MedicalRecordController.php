<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMedicalRecordRequest;
use App\Http\Requests\UpdateMedicalRecordRequest;
use App\Http\Resources\MedicalRecordResource;
use App\Models\Appointment;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

// The medical record of an appointment, for the doctor of the appointment only
class MedicalRecordController extends Controller
{
    use ApiResponse;

    public function show(Request $request, Appointment $appointment)
    {
        // the policy checks that this doctor is the doctor of the appointment (rules 3 and 21)
        if (! $request->user()->can('manageMedicalRecord', $appointment)) {
            return $this->error('Only the assigned doctor can access this medical record.', 403);
        }

        $record = $appointment->medicalRecord;

        if (! $record) {
            return $this->error('The requested resource was not found.', 404);
        }

        return $this->success((new MedicalRecordResource($record))->resolve(), 'Medical record.');
    }

    public function store(StoreMedicalRecordRequest $request, Appointment $appointment)
    {
        if (! $request->user()->can('manageMedicalRecord', $appointment)) {
            return $this->error('Only the assigned doctor can manage this medical record.', 403);
        }

        // the record is written when the patient is in the clinic
        if ($appointment->status !== AppointmentStatus::Arrived) {
            return $this->error('A medical record can only be created while the patient has arrived.', 422);
        }

        if ($appointment->medicalRecord()->exists()) {
            return $this->error('This appointment already has a medical record.', 409);
        }

        $record = $appointment->medicalRecord()->create($request->validated());

        return $this->success((new MedicalRecordResource($record))->resolve(), 'Medical record created successfully.', 201);
    }

    public function update(UpdateMedicalRecordRequest $request, Appointment $appointment)
    {
        if (! $request->user()->can('manageMedicalRecord', $appointment)) {
            return $this->error('Only the assigned doctor can manage this medical record.', 403);
        }

        $record = $appointment->medicalRecord;

        if (! $record) {
            return $this->error('The requested resource was not found.', 404);
        }

        $record->update($request->validated());

        return $this->success((new MedicalRecordResource($record))->resolve(), 'Medical record updated successfully.');
    }
}
