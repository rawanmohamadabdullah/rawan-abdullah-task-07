<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The resource model is a DoctorProfile (its "user" relation must be loaded).
 */
class DoctorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->user->name,
            'appointment_duration_minutes' => $this->appointment_duration_minutes,
            'specialties' => $this->whenLoaded('specialties', fn () => $this->specialties
                ->map(fn ($specialty) => ['id' => $specialty->id, 'name' => $specialty->name])
                ->values()),
            'working_hours' => $this->whenLoaded('workingHours', fn () => $this->workingHours
                ->sortBy(fn ($hour) => $hour->day_of_week.$hour->start_time)
                ->map(fn ($hour) => [
                    'day_of_week' => (int) $hour->day_of_week,
                    'start_time' => substr($hour->start_time, 0, 5),
                    'end_time' => substr($hour->end_time, 0, 5),
                ])
                ->values()),
            // Contact details and status are shown only to users who manage doctors.
            $this->mergeWhen((bool) $request->user()?->can('doctors.manage'), [
                'email' => $this->user->email,
                'phone' => $this->user->phone,
                'is_active' => $this->user->is_active,
            ]),
        ];
    }
}
