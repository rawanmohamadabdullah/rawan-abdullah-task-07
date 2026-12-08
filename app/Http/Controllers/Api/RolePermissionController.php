<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RolePermissionsRequest;
use App\Http\Resources\PermissionResource;
use App\Traits\ApiResponse;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    use ApiResponse;

    private const MANAGER_ROLE = 'manager';

    // The permissions of one role.

    public function index(Role $role)
    {
        return $this->success(
            PermissionResource::collection($role->permissions()->orderBy('name')->get())->resolve(),
            'Role permissions.'
        );
    }

    // Add permissions to a role.

    public function store(RolePermissionsRequest $request, Role $role)
    {
        if ($role->name === self::MANAGER_ROLE) {
            return $this->error('The primary manager account or role is protected.', 403);
        }

        $role->givePermissionTo($request->input('permissions'));

        return $this->success(
            PermissionResource::collection($role->permissions()->orderBy('name')->get())->resolve(),
            'Permissions added to the role.'
        );
    }

    //Remove only the listed permissions from a role

    public function destroy(RolePermissionsRequest $request, Role $role)
    {
        if ($role->name === self::MANAGER_ROLE) {
            return $this->error('The primary manager account or role is protected.', 403);
        }

        foreach ($request->input('permissions') as $permissionName) {
            $role->revokePermissionTo($permissionName);
        }

        return $this->success(
            PermissionResource::collection($role->permissions()->orderBy('name')->get())->resolve(),
            'Permissions removed from the role.'
        );
    }
}
