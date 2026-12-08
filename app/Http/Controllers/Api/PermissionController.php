<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionResource;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    use ApiResponse;

    //All permissions
    public function index(Request $request)
    {
        $query = Permission::where('guard_name', 'api');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->input('search').'%');
        }

        // The group is the part before the dot, for example "appointments" in "appointments.create-own".
        if ($request->filled('group')) {
            $query->where('name', 'like', $request->input('group').'.%');
        }

        $permissions = $query->orderBy('name')->paginate($this->perPage($request));

        return $this->paginated(
            $permissions,
            PermissionResource::collection($permissions->getCollection())->resolve(),
            'Permissions list.'
        );
    }
}
