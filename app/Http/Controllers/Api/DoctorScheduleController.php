<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DoctorScheduleRequest;
use App\Http\Resources\DoctorResource;
use App\Models\DoctorProfile;
use App\Services\DoctorScheduleService;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;

class DoctorScheduleController extends Controller
{
    use ApiResponse;

    //Replace the whole weekly schedule of a doctor with the sent periods.

    public function update(DoctorScheduleRequest $request, DoctorProfile $doctor, DoctorScheduleService $service)
    {
        // Clean array sorted by day and start time, so the checks below are easy.
        $schedule = collect($request->validated('schedule'))
            ->map(fn ($period) => [
                'day_of_week' => (int) $period['day_of_week'],
                'start_time' => $period['start_time'],
                'end_time' => $period['end_time'],
            ])
            ->sort(fn ($a, $b) => [$a['day_of_week'], $a['start_time']] <=> [$b['day_of_week'], $b['start_time']])
            ->values()
            ->all();

        foreach ($schedule as $index => $period) {
            // The times are like "10:00", so comparing them as text works.
            if ($period['end_time'] <= $period['start_time']) {
                return $this->error('The end time must be after the start time.', 422, [
                    'schedule' => ['Invalid period on day '.$period['day_of_week'].' starting at '.$period['start_time'].'.'],
                ]);
            }

            // Two periods of the same day must not overlap.
            if ($index > 0) {
                $previous = $schedule[$index - 1];

                if ($previous['day_of_week'] === $period['day_of_week'] && $previous['end_time'] > $period['start_time']) {
                    return $this->error('The working periods of the same day must not overlap.', 422, [
                        'schedule' => ['Overlapping periods on day '.$period['day_of_week'].'.'],
                    ]);
                }
            }
        }

        // Do not silently break appointments that are already booked.
        $conflicts = $service->scheduleConflicts($doctor, $schedule, (int) $doctor->appointment_duration_minutes);

        if ($conflicts) {
            return $this->error(
                'The new schedule conflicts with existing upcoming appointments.',
                409,
                ['appointments' => $conflicts]
            );
        }

        DB::transaction(function () use ($doctor, $schedule) {
            $doctor->workingHours()->delete();
            $doctor->workingHours()->createMany($schedule);
        });

        $doctor->load(['user', 'specialties', 'workingHours']);

        return $this->success((new DoctorResource($doctor))->resolve(), 'Doctor schedule updated successfully.');
    }
}
