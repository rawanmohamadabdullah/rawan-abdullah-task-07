<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Clear the cached permissions so the package reads the new data.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Profile
            'profile.view',

            // Specialties
            'specialties.view',
            'specialties.manage',

            // Doctors
            'doctors.view',
            'doctors.manage',
            'doctors.manage-specialties',
            'doctors.manage-schedule',

            // Available slots
            'slots.view',

            // Appointments
            'appointments.create-own',
            'appointments.create-any',
            'appointments.view-own',
            'appointments.view-any',
            'appointments.view-doctor-schedule',
            'appointments.confirm',
            'appointments.cancel-own',
            'appointments.cancel-any',
            'appointments.mark-arrived',
            'appointments.mark-no-show',
            'appointments.complete',

            // Medical records
            'medical-records.view-own',
            'medical-records.manage-assigned',

            // Patients
            'patients.view',
            'patients.register',
            'patients.remove-restriction',

            // Roles and permissions management
            'roles.view',
            'roles.manage',
            'permissions.view',
            'roles.assign',
        ];

        foreach ($permissions as $name) {
            
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'api',
            ]);
        }
    }
}
