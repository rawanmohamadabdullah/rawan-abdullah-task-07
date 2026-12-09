<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

// The booking rules and the status changes of the appointments.
// The rules are here (and not in the controllers) so every endpoint uses the same checks.
// When a rule is broken we stop with abort(), the error handler in bootstrap/app.php makes the JSON response.
class AppointmentService
{
    protected $slotService;

    public function __construct(SlotService $slotService)
    {
        $this->slotService = $slotService;
    }

    // Book a new appointment
    public function book(User $patient, DoctorProfile $doctor, $specialtyId, Carbon $start, User $creator, AppointmentStatus $status)
    {
        // rule 5: no booking in the past
        if ($start->lte(now())) {
            abort(422, 'Appointments cannot be booked in the past.');
        }

        // the doctor must be active
        if (! $doctor->user->is_active) {
            abort(422, 'The selected doctor is not available.');
        }

        // rule 10: the doctor must have this specialty
        if (! $doctor->specialties()->where('specialties.id', $specialtyId)->exists()) {
            abort(422, 'The selected doctor does not provide this specialty.');
        }

        // rules 8 and 9: the start must be one of the slots of the doctor.
        // The end time is not sent by the user, we calculate it from the duration of the doctor.
        if (! $this->slotService->isWorkingSlot($doctor, $start)) {
            abort(422, "The selected time is outside the doctor's working hours.");
        }

        $end = $start->copy()->addMinutes((int) $doctor->appointment_duration_minutes);

        // rule 22: the checks and the insert are in one transaction with locks
        return DB::transaction(function () use ($patient, $doctor, $specialtyId, $start, $end, $creator, $status) {

            // Lock the doctor row. If two requests come for the same doctor,
            // the second one waits here until the first one finishes, then it sees the new appointment.
            // Always the doctor first and then the patient, to avoid a deadlock.
            DoctorProfile::where('id', $doctor->id)->lockForUpdate()->first();
            User::where('id', $patient->id)->lockForUpdate()->first();

            // rule 7: the doctor has no other appointment at this time
            $doctorIsBusy = Appointment::where('doctor_profile_id', $doctor->id)
                ->occupyingSlot()
                ->where('start_at', '<', $end)
                ->where('end_at', '>', $start)
                ->exists();

            if ($doctorIsBusy) {
                abort(409, 'This appointment slot is no longer available.');
            }

            // rule 6: the patient has no other appointment at this time (with any doctor)
            $patientIsBusy = Appointment::where('patient_id', $patient->id)
                ->occupyingSlot()
                ->where('start_at', '<', $end)
                ->where('end_at', '>', $start)
                ->exists();

            if ($patientIsBusy) {
                abort(409, 'The patient already has an appointment at this time.');
            }

            return Appointment::create([
                'patient_id' => $patient->id,
                'doctor_profile_id' => $doctor->id,
                'specialty_id' => $specialtyId,
                'start_at' => $start,
                'end_at' => $end,
                'status' => $status,
                'created_by' => $creator->id,
            ]);
        });
    }

    // Cancel an appointment. $isPatient is true when the patient cancels his own appointment.
    public function cancel(Appointment $appointment, User $user, $isPatient)
    {
        // rule 17: only pending and confirmed appointments can be cancelled
        if (! $appointment->status->canTransitionTo(AppointmentStatus::Cancelled)) {
            abort(422, 'This appointment status transition is not allowed.');
        }

        // rule 11: the patient can cancel only 6 hours or more before the start.
        // Reception and manager can cancel at any time (rule 12).
        if ($isPatient && now()->addHours(6)->gt($appointment->start_at)) {
            abort(422, 'Appointments can only be cancelled at least 6 hours before their start time.');
        }

        // The status is not pending or confirmed anymore, so the slot is free again immediately.
        $appointment->update([
            'status' => AppointmentStatus::Cancelled,
            'cancelled_at' => now(),
            'cancelled_by' => $user->id,
        ]);

        return $appointment;
    }

    // Used for confirm and arrived
    public function changeStatus(Appointment $appointment, AppointmentStatus $newStatus)
    {
        // rule 17
        if (! $appointment->status->canTransitionTo($newStatus)) {
            abort(422, 'This appointment status transition is not allowed.');
        }

        $appointment->update(['status' => $newStatus]);

        return $appointment;
    }

    // The patient did not come
    public function markNoShow(Appointment $appointment)
    {
        if (! $appointment->status->canTransitionTo(AppointmentStatus::NoShow)) {
            abort(422, 'This appointment status transition is not allowed.');
        }

        // we can say the patient did not come only after the appointment is finished
        if (now()->lt($appointment->end_at)) {
            abort(422, 'The appointment has not ended yet.');
        }

        DB::transaction(function () use ($appointment) {
            $appointment->update(['status' => AppointmentStatus::NoShow]);

            $this->checkRestriction($appointment->patient);
        });

        return $appointment;
    }

    // rule 15: two no-shows in 60 days = the patient can not book online for 14 days
    private function checkRestriction(User $patient)
    {
        $query = Appointment::where('patient_id', $patient->id)
            ->where('status', AppointmentStatus::NoShow->value)
            ->where('start_at', '>=', now()->subDays(60));

        // the no-shows before the last restriction (or before the manager removed it) are not counted again
        if ($patient->restriction_reset_at) {
            $query->where('start_at', '>', $patient->restriction_reset_at);
        }

        $noShowCount = $query->count();

        $alreadyRestricted = $patient->booking_restricted_until && $patient->booking_restricted_until->isFuture();

        // a new no-show of a restricted patient starts a new 14 days period (question 6 in the analysis)
        if ($noShowCount >= 2 || $alreadyRestricted) {
            $patient->update([
                'booking_restricted_until' => now()->addDays(14),
                'restriction_reset_at' => now(),
            ]);
        }
    }

    // The doctor finishes the appointment
    public function complete(Appointment $appointment)
    {
        if (! $appointment->status->canTransitionTo(AppointmentStatus::Completed)) {
            abort(422, 'This appointment status transition is not allowed.');
        }

        // the doctor must write the medical record before he completes the appointment
        if (! $appointment->medicalRecord()->exists()) {
            abort(422, 'A medical record is required before completing the appointment.');
        }

        $appointment->update(['status' => AppointmentStatus::Completed]);

        return $appointment;
    }
}
