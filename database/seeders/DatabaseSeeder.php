<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // The order matters: permissions first, then roles, then users that need the roles.
        $this->call([
            PermissionSeeder::class,
            ManagerRoleSeeder::class,
            ReceptionistRoleSeeder::class,
            DoctorRoleSeeder::class,
            PatientRoleSeeder::class,
            DemoDataSeeder::class,
            AppointmentSeeder::class,
        ]);
    }
}
