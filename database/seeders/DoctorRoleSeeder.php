<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DoctorRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'doctor',
            'guard_name' => 'api',
        ]);

    
        $role->syncPermissions([
            'profile.view',
            'appointments.view-doctor-schedule',
            'appointments.complete',
            'medical-records.manage-assigned',
        ]);
    }
}
