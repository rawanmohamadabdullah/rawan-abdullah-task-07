<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The permission is checked by the route middleware.
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'alpha_dash', 'max:50',
                Rule::unique('roles', 'name')->where('guard_name', 'api'),
            ],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [
                'string', 'distinct',
                Rule::exists('permissions', 'name')->where('guard_name', 'api'),
            ],
        ];
    }
}
