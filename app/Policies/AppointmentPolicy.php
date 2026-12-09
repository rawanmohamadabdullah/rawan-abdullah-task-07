<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    // The patient can cancel only his own appointment
    public function cancel(User $user, Appointment $appointment)
    {
        return (int) $appointment->patient_id === (int) $user->id;
    }

    // The patient can see the treatment details only of his own appointment
    public function viewMedicalRecord(User $user, Appointment $appointment)
    {
        return (int) $appointment->patient_id === (int) $user->id;
    }

    // Only the doctor of the appointment can complete it
    public function complete(User $user, Appointment $appointment)
    {
        return $this->isAppointmentDoctor($user, $appointment);
    }

    // Only the doctor of the appointment can read or write its medical record
    public function manageMedicalRecord(User $user, Appointment $appointment)
    {
        return $this->isAppointmentDoctor($user, $appointment);
    }

    private function isAppointmentDoctor(User $user, Appointment $appointment)
    {
        // a user without a doctor profile is not a doctor
        if (! $user->doctorProfile) {
            return false;
        }

        return (int) $user->doctorProfile->id === (int) $appointment->doctor_profile_id;
    }
}
