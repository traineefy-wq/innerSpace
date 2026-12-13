<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['sometimes', 'string', 'min:1', 'max:120'],
            'country' => ['sometimes', 'nullable', 'string', 'max:80'],
            'preferred_language' => ['sometimes', 'string', 'min:1', 'max:50'],
            'memory_enabled' => ['sometimes', 'boolean'],
            'ai_tone' => ['sometimes', 'string', Rule::in(array_keys(config('innerspace.tones')))],
            'reminders_enabled' => ['sometimes', 'boolean'],
            'reminder_hour' => ['sometimes', 'integer', Rule::in(config('innerspace.reminders.hours'))],
        ];
    }
}
