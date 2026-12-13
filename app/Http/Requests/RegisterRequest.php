<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        $rules = [
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'marketing_consent' => ['nullable', 'boolean'],
        ];
        foreach (config('innerspace.required_signup_consents') as $consent) {
            $rules[$consent] = ['accepted'];
        }

        return $rules;
    }

    public function messages(): array
    {
        $messages = [
            'full_name.required' => 'Please enter your full name.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'An account with this email already exists. Try logging in instead.',
            'password.required' => 'Please enter password.',
            'password.min' => 'Password should be at least 8 characters.',
            'password.confirmed' => 'Password and confirm password do not match.',
        ];
        foreach (config('innerspace.required_signup_consents') as $consent) {
            $messages["{$consent}.accepted"] = 'Please accept all required safety, privacy, and consent acknowledgements.';
        }

        return $messages;
    }
}
