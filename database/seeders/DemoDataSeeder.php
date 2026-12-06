<?php

namespace Database\Seeders;

use App\Models\DoctorProfile;
use App\Models\DoctorWorkingHour;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {

        $specialtyNames = [
            'Orthodontics',
            'Oral Surgery',
            'Implants',
            'Endodontics',
            'Cosmetic Dentistry',
        ];

        foreach ($specialtyNames as $name) {
            Specialty::firstOrCreate(['name' => $name]);
        }


        $specialties = Specialty::pluck('id', 'name');


        $manager = User::firstOrCreate(
            ['email' => 'manager@clinic.test'],
            ['name' => 'Clinic Manager', 'phone' => '+10000000001', 'password' => 'password']
        );
        $manager->assignRole('manager');

        $receptionist = User::firstOrCreate(
            ['email' => 'reception@clinic.test'],
            ['name' => 'Rita Receptionist', 'phone' => '+10000000002', 'password' => 'password']
        );
        $receptionist->assignRole('receptionist');


        $doctor1 = User::firstOrCreate(
            ['email' => 'ahmad.doctor@clinic.test'],
            ['name' => 'Dr. Ahmad Khalil', 'phone' => '+10000000003', 'password' => 'password']
        );
        $doctor1->assignRole('doctor');

        $profile1 = DoctorProfile::firstOrCreate(
            ['user_id' => $doctor1->id],
            ['appointment_duration_minutes' => 30]
        );
        $profile1->specialties()->sync([
            $specialties['Orthodontics'],
            $specialties['Cosmetic Dentistry'],
        ]);


        foreach ([0, 2] as $day) {
            DoctorWorkingHour::firstOrCreate(
                ['doctor_profile_id' => $profile1->id, 'day_of_week' => $day, 'start_time' => '10:00:00'],
                ['end_time' => '16:00:00']
            );
        }

        //  Doctor 2
        $doctor2 = User::firstOrCreate(
            ['email' => 'sara.doctor@clinic.test'],
            ['name' => 'Dr. Sara Nasser', 'phone' => '+10000000004', 'password' => 'password']
        );
        $doctor2->assignRole('doctor');

        $profile2 = DoctorProfile::firstOrCreate(
            ['user_id' => $doctor2->id],
            ['appointment_duration_minutes' => 45]
        );
        $profile2->specialties()->sync([
            $specialties['Implants'],
        ]);

        // 1 = Monday, 3 = Wednesday, 4 = Thursday
        foreach ([1, 3, 4] as $day) {
            DoctorWorkingHour::firstOrCreate(
                ['doctor_profile_id' => $profile2->id, 'day_of_week' => $day, 'start_time' => '09:00:00'],
                ['end_time' => '15:00:00']
            );
        }

        //  Patients
        $patient1 = User::firstOrCreate(
            ['email' => 'patient1@clinic.test'],
            ['name' => 'Omar Patient', 'phone' => '+10000000005', 'password' => 'password']
        );
        $patient1->assignRole('patient');

        $patient2 = User::firstOrCreate(
            ['email' => 'patient2@clinic.test'],
            ['name' => 'Lina Patient', 'phone' => '+10000000006', 'password' => 'password']
        );
        $patient2->assignRole('patient');

        // This patient is restricted, so we can test the restriction rule.
        $restricted = User::firstOrCreate(
            ['email' => 'restricted@clinic.test'],
            [
                'name' => 'Rami Restricted',
                'phone' => '+10000000007',
                'password' => 'password',
                'booking_restricted_until' => now()->addDays(10),
                'restriction_reset_at' => now(),
            ]
        );
        $restricted->assignRole('patient');
    }
}
