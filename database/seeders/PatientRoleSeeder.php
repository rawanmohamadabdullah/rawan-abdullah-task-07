<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class PatientRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'patient',
            'guard_name' => 'api',
        ]);

        
        $role->syncPermissions([
            'profile.view',
            'specialties.view',
            'doctors.view',
            'slots.view',
            'appointments.create-own',
            'appointments.view-own',
            'appointments.cancel-own',
            'medical-records.view-own',
        ]);
    }
}
