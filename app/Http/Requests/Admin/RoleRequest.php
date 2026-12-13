<?php

namespace App\Http\Requests\Admin;

use App\Models\AdminRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by the admin.can:roles.manage route middleware
    }

    public function rules(): array
    {
        $ignore = $this->route('role')?->id;

        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('admin_roles', 'name')->ignore($ignore)],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in(AdminRole::allKeys())],
        ];
    }

    public function messages(): array
    {
        return [
            'permissions.required' => 'Pick at least one permission.',
            'permissions.min' => 'Pick at least one permission.',
            'permissions.*.in' => 'One of the selected permissions is not valid.',
        ];
    }
}
