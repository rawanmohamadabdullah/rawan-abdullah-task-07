<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    use ApiResponse;

    // The manager role can never be changed or deleted.
    private const MANAGER_ROLE = 'manager';

    private const BASE_ROLES = ['manager', 'receptionist', 'doctor', 'patient'];

    //All roles with their permissions.

    public function index(Request $request)
    {
        $query = Role::where('guard_name', 'api')->with('permissions');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->input('search').'%');
        }

        // Only roles that have this permission.
        if ($request->filled('permission')) {
            $query->whereHas('permissions', fn ($q) => $q->where('name', $request->input('permission')));
        }

        $roles = $query->orderBy('name')->paginate($this->perPage($request));

        return $this->paginated(
            $roles,
            RoleResource::collection($roles->getCollection())->resolve(),
            'Roles list.'
        );
    }

    // Create a role with its permissions.

    public function store(StoreRoleRequest $request)
    {
        $role = DB::transaction(function () use ($request) {
            $role = Role::create([
                'name' => $request->input('name'),
                'guard_name' => 'api',
            ]);
            $role->syncPermissions($request->input('permissions', []));

            return $role;
        });

        $role->load('permissions');

        return $this->success((new RoleResource($role))->resolve(), 'Role created successfully.', 201);
    }

    //Rename a role or replace its permissions.

    public function update(UpdateRoleRequest $request, Role $role)
    {
        if ($role->name === self::MANAGER_ROLE) {
            return $this->error('The primary manager account or role is protected.', 403);
        }

        $newName = $request->input('name');
        $isRename = $newName !== null && $newName !== $role->name;

        if ($isRename && in_array($role->name, self::BASE_ROLES, true)) {
            return $this->error('Base roles cannot be renamed.', 403);
        }

        DB::transaction(function () use ($request, $role, $isRename, $newName) {
            if ($isRename) {
                $role->update(['name' => $newName]);
            }

            if ($request->has('permissions')) {
                $role->syncPermissions($request->input('permissions'));
            }
        });

        // Make sure the package does not keep old role data in its cache.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role->load('permissions');

        return $this->success((new RoleResource($role))->resolve(), 'Role updated successfully.');
    }

    //Delete a role that is not protected and is not assigned to any user.

    public function destroy(Role $role)
    {
        if ($role->name === self::MANAGER_ROLE) {
            return $this->error('The primary manager account or role is protected.', 403);
        }

        if (in_array($role->name, self::BASE_ROLES, true)) {
            return $this->error('Base roles cannot be deleted.', 403);
        }

        if ($role->users()->exists()) {
            return $this->error('The role is assigned to users and cannot be deleted.', 409);
        }

        $role->delete();

        return $this->success(null, 'Role deleted successfully.');
    }
}
