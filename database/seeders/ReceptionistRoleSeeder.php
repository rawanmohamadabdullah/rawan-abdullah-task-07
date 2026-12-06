<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class ReceptionistRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'receptionist',
            'guard_name' => 'api',
        ]);

        // reception can never read or edit diagnoses.
        $role->syncPermissions([
            'profile.view',
            'specialties.view',
            'doctors.view',
            'slots.view',
            'appointments.create-any',
            'appointments.view-any',
            'appointments.confirm',
            'appointments.cancel-any',
            'appointments.mark-arrived',
            'appointments.mark-no-show',
            'patients.view',
            'patients.register',
        ]);
    }
}
