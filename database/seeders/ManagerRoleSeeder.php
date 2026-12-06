<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ManagerRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'manager',
            'guard_name' => 'api',
        ]);

    
        $role->syncPermissions(Permission::where('guard_name', 'api')->get());
    }
}
