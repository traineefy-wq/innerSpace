<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by the admin.can:staff.manage route middleware
    }

    public function rules(): array
    {
        return [
            'email' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'email', 'max:255'],
            'role_id' => ['required', 'integer', 'exists:admin_roles,id'],
        ];
    }
}
