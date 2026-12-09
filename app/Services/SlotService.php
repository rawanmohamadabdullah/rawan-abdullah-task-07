<?php

namespace App\Services;

use App\Models\DoctorProfile;
use Carbon\Carbon;

// Everything about the time slots of a doctor
class SlotService
{
    // All the slots of the doctor in one date, from his working hours (booked or not)
    private function allSlots(DoctorProfile $doctor, Carbon $date)
    {
        $duration = (int) $doctor->appointment_duration_minutes;

        // only the working periods of this weekday (0 = Sunday)
        $periods = $doctor->workingHours()
            ->where('day_of_week', $date->dayOfWeek)
            ->orderBy('start_time')
            ->get();

        $slots = [];

        foreach ($periods as $period) {
            $slotStart = $date->copy()->setTimeFromTimeString($period->start_time);
            $periodEnd = $date->copy()->setTimeFromTimeString($period->end_time);

            // the whole slot must finish before the end of the period
            while ($slotStart->copy()->addMinutes($duration)->lte($periodEnd)) {
                $slots[] = $slotStart->copy();
                $slotStart->addMinutes($duration);
            }
        }

        return $slots;
    }

    // Is this start time one of the slots of the doctor?
    public function isWorkingSlot(DoctorProfile $doctor, Carbon $start)
    {
        foreach ($this->allSlots($doctor, $start) as $slot) {
            if ($slot->format('H:i') === $start->format('H:i')) {
                return true;
            }
        }

        return false;
    }

    // The free slots of the doctor in one date, like ["10:00", "10:30"]
    public function getAvailableSlots(DoctorProfile $doctor, Carbon $date)
    {
        $duration = (int) $doctor->appointment_duration_minutes;

        // the appointments of this day that still keep the slot (cancelled and no-show are not here)
        $booked = $doctor->appointments()
            ->occupyingSlot()
            ->whereBetween('start_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->get();

        $available = [];

        foreach ($this->allSlots($doctor, $date) as $slotStart) {
            $slotEnd = $slotStart->copy()->addMinutes($duration);

            // a slot in the past can not be booked
            if ($slotStart->lte(now())) {
                continue;
            }

            // the slot is booked if an appointment overlaps with it
            $isBooked = $booked->contains(function ($appointment) use ($slotStart, $slotEnd) {
                return $appointment->start_at->lt($slotEnd) && $appointment->end_at->gt($slotStart);
            });

            if (! $isBooked) {
                $available[] = $slotStart->format('H:i');
            }
        }

        return $available;
    }
}
