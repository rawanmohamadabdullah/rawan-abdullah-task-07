<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;


class AuthController extends Controller
{
    use ApiResponse;


    public function register(RegisterRequest $request)
    {
        $validated=$request->validated();
        $user = User::create([
            $validated
        ]);

        $user->assignRole('patient');

        $token = auth('api')->login($user);

        return $this->success($this->tokenData($token, $user), 'Registered successfully.', 201);
    }


    public function login(LoginRequest $request)
    {
        $token = auth('api')->attempt([
            'email' => $request->input('email'),
            'password' => $request->input('password'),
        ]);

        if (! $token) {
            return $this->error('Invalid email or password.', 401);
        }

        $user = auth('api')->user();

        // A disabled account must not receive a working token.
        if (! $user->is_active) {
            auth('api')->logout();

            return $this->error('Your account is disabled.', 403);
        }

        return $this->success($this->tokenData($token, $user), 'Logged in successfully.');
    }


    public function logout()
    {
        auth('api')->logout();

        return $this->success(null, 'Logged out successfully.');
    }

    public function me()
    {
        $user = auth('api')->user();

        return $this->success((new UserResource($user))->resolve(), 'Current user data.');
    }

    
    private function tokenData(string $token, User $user): array
    {
        return [
            'access_token' => $token,
            'token_type' => 'bearer',
            // The TTL in the config is in minutes, we return seconds.
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user' => (new UserResource($user))->resolve(),
        ];
    }
}
