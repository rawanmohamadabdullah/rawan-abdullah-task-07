<?php

namespace App\Http\Resources;

use App\Enums\AppointmentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'start_at' => $this->start_at->format('Y-m-d H:i'),
            'end_at' => $this->end_at->format('Y-m-d H:i'),
            'status' => $this->status->value,
            'cancelled_at' => $this->cancelled_at ? $this->cancelled_at->format('Y-m-d H:i') : null,
            'doctor' => $this->whenLoaded('doctorProfile', fn () => [
                'id' => $this->doctorProfile->id,
                'name' => $this->doctorProfile->user->name,
            ]),
            'specialty' => $this->whenLoaded('specialty', fn () => [
                'id' => $this->specialty->id,
                'name' => $this->specialty->name,
            ]),
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient->id,
                'name' => $this->patient->name,
                'phone' => $this->patient->phone,
            ]),
            // The treatment details are shown only when the appointment is completed.
            // Only the patient controller loads the medical record, so reception never gets it.
            'treatment' => $this->when(
                $this->status === AppointmentStatus::Completed && $this->relationLoaded('medicalRecord') && $this->medicalRecord !== null,
                fn () => [
                    'diagnosis' => $this->medicalRecord->diagnosis,
                    'prescription' => $this->medicalRecord->prescription,
                    'procedures' => $this->medicalRecord->procedures,
                ]
            ),
        ];
    }
}
