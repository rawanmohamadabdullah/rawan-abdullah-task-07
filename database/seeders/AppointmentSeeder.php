<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\Specialty;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

// A few appointments to test the API (the dates are calculated from today)
class AppointmentSeeder extends Seeder
{
    public function run(): void
    {
        $doctor1 = User::where('email', 'ahmad.doctor@clinic.test')->first()->doctorProfile;
        $doctor2 = User::where('email', 'sara.doctor@clinic.test')->first()->doctorProfile;

        $patient1 = User::where('email', 'patient1@clinic.test')->first();
        $patient2 = User::where('email', 'patient2@clinic.test')->first();

        $specialties = Specialty::pluck('id', 'name');

        // Doctor 1 works on Sunday and Tuesday (30 minutes), doctor 2 on Monday, Wednesday and Thursday (45 minutes)
        $lastSunday = now()->previous(Carbon::SUNDAY);
        $lastTuesday = now()->previous(Carbon::TUESDAY);
        $nextMonday = now()->next(Carbon::MONDAY);
        $nextWednesday = now()->next(Carbon::WEDNESDAY);

        // 1) an old completed appointment with a medical record
        $completed = Appointment::firstOrCreate(
            [
                'patient_id' => $patient1->id,
                'doctor_profile_id' => $doctor1->id,
                'start_at' => $lastSunday->copy()->setTime(10, 0),
            ],
            [
                'specialty_id' => $specialties['Orthodontics'],
                'end_at' => $lastSunday->copy()->setTime(10, 30),
                'status' => AppointmentStatus::Completed,
                'created_by' => $patient1->id,
            ]
        );

        MedicalRecord::firstOrCreate(
            ['appointment_id' => $completed->id],
            [
                'diagnosis' => 'Crowded lower teeth',
                'prescription' => 'Ibuprofen 400 mg when needed',
                'procedures' => 'Teeth cleaning and braces consultation',
                'notes' => 'Patient is afraid of injections',
            ]
        );

        // 2) an old confirmed appointment: use it to test arrived and no-show
        Appointment::firstOrCreate(
            [
                'patient_id' => $patient2->id,
                'doctor_profile_id' => $doctor1->id,
                'start_at' => $lastTuesday->copy()->setTime(10, 30),
            ],
            [
                'specialty_id' => $specialties['Cosmetic Dentistry'],
                'end_at' => $lastTuesday->copy()->setTime(11, 0),
                'status' => AppointmentStatus::Confirmed,
                'created_by' => $patient2->id,
            ]
        );

        // 3) two more old confirmed appointments for patient 2: use them to test no-show.
        // After the second no-show the patient is restricted automatically.
        Appointment::firstOrCreate(
            [
                'patient_id' => $patient2->id,
                'doctor_profile_id' => $doctor1->id,
                'start_at' => $lastSunday->copy()->setTime(11, 0),
            ],
            [
                'specialty_id' => $specialties['Cosmetic Dentistry'],
                'end_at' => $lastSunday->copy()->setTime(11, 30),
                'status' => AppointmentStatus::Confirmed,
                'created_by' => $patient2->id,
            ]
        );

        Appointment::firstOrCreate(
            [
                'patient_id' => $patient2->id,
                'doctor_profile_id' => $doctor1->id,
                'start_at' => $lastTuesday->copy()->setTime(11, 0),
            ],
            [
                'specialty_id' => $specialties['Orthodontics'],
                'end_at' => $lastTuesday->copy()->setTime(11, 30),
                'status' => AppointmentStatus::Confirmed,
                'created_by' => $patient2->id,
            ]
        );

        // 4) a future confirmed appointment: use it to test the cancel
        Appointment::firstOrCreate(
            [
                'patient_id' => $patient1->id,
                'doctor_profile_id' => $doctor2->id,
                'start_at' => $nextMonday->copy()->setTime(9, 0),
            ],
            [
                'specialty_id' => $specialties['Implants'],
                'end_at' => $nextMonday->copy()->setTime(9, 45),
                'status' => AppointmentStatus::Confirmed,
                'created_by' => $patient1->id,
            ]
        );

        // 5) a future pending appointment: use it to test the confirm
        Appointment::firstOrCreate(
            [
                'patient_id' => $patient2->id,
                'doctor_profile_id' => $doctor2->id,
                'start_at' => $nextWednesday->copy()->setTime(9, 45),
            ],
            [
                'specialty_id' => $specialties['Implants'],
                'end_at' => $nextWednesday->copy()->setTime(10, 30),
                'status' => AppointmentStatus::Pending,
                'created_by' => $patient2->id,
            ]
        );
    }
}
