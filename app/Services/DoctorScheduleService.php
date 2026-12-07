<?php

namespace App\Services;

use App\Models\DoctorProfile;
use Illuminate\Support\Collection;

/*
  Checks if a change in a doctor's schedule, duration or specialties
  would break appointments that are already booked in the future.
 */
class DoctorScheduleService
{
    // Does the doctor have future appointments that still hold a time slot
    public function hasUpcomingAppointments(DoctorProfile $doctor): bool
    {
        return $doctor->appointments()->occupyingSlot()->where('start_at', '>', now())->exists();
    }

    //The saved weekly schedule as simple arrays with times like "10:00". 
    public function currentSchedule(DoctorProfile $doctor): array
    {
        return $doctor->workingHours
            ->map(fn ($hour) => [
                'day_of_week' => (int) $hour->day_of_week,
                'start_time' => substr($hour->start_time, 0, 5),
                'end_time' => substr($hour->end_time, 0, 5),
            ])->values()->all();
    }

    // Upcoming appointments that do not fit the given weekly schedule and duration.

    public function scheduleConflicts(DoctorProfile $doctor, array $schedule, int $duration): array
    {
        $conflicts = $doctor->appointments()
            ->occupyingSlot()
            ->where('start_at', '>', now())
            ->get()
            ->filter(fn ($appointment) => ! $this->fitsSchedule($appointment, $schedule, $duration));

        return $this->describe($conflicts);
    }

    //Upcoming appointments whose specialty is not in the new list of specialties.
    public function specialtyConflicts(DoctorProfile $doctor, array $specialtyIds): array
    {
        $conflicts = $doctor->appointments()
            ->occupyingSlot()
            ->where('start_at', '>', now())
            ->whereNotIn('specialty_id', $specialtyIds)
            ->get();

        return $this->describe($conflicts);
    }

    /*
      The appointment must be inside one working period of its weekday
      and must start exactly on a slot (period start + n * duration).
     */
    private function fitsSchedule($appointment, array $schedule, int $duration): bool
    {
        $day = $appointment->start_at->dayOfWeek; // 0 = Sunday, like the database
        $start = $appointment->start_at->format('H:i');
        $end = $appointment->end_at->format('H:i');

        foreach ($schedule as $period) {
            if ($period['day_of_week'] !== $day) {
                continue;
            }

            if ($start < $period['start_time'] || $end > $period['end_time']) {
                continue;
            }

            $minutesFromPeriodStart = $this->toMinutes($start) - $this->toMinutes($period['start_time']);

            if ($minutesFromPeriodStart % $duration === 0) {
                return true;
            }
        }

        return false;
    }

    private function toMinutes(string $time): int
    {
        [$hours, $minutes] = explode(':', $time);

        return ((int) $hours * 60) + (int) $minutes;
    }

    private function describe(Collection $appointments): array
    {
        return $appointments
            ->map(fn ($appointment) => [
                'id' => $appointment->id,
                'start_at' => $appointment->start_at->toIso8601String(),
                'end_at' => $appointment->end_at->toIso8601String(),
                'status' => $appointment->status->value,
            ])->values()->all();
    }
}
