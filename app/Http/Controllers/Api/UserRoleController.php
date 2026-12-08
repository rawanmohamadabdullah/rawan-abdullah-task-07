<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;


class UserRoleController extends Controller
{
    use ApiResponse;

    //Give a user one role. His old role is replaced
    public function update(AssignRoleRequest $request, User $user)
    {
        $newRole = $request->input('role');

        // A doctor needs a doctor profile, so doctor accounts are managed from the doctors endpoints.
        if ($user->hasRole('doctor') !== ($newRole === 'doctor')) {
            return $this->error('Doctor accounts are managed from the doctors section.', 422);
        }

        // Never leave the clinic without a manager.
        if ($user->hasRole('manager') && $newRole !== 'manager' && User::role('manager', 'api')->count() === 1) {
            return $this->error('The primary manager account or role is protected.', 403);
        }

        $user->syncRoles([$newRole]);

        // fresh() loads the user again, so the response shows the new role.
        return $this->success((new UserResource($user->fresh()))->resolve(), 'Role assigned successfully.');
    }
}
