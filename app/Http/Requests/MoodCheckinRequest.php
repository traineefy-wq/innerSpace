<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoodCheckinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mood_score' => ['required', 'integer', 'between:1,10'],
            'emotions' => ['required', 'array', 'min:1'],
            'emotions.*' => ['string', Rule::in(config('innerspace.emotions'))],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_safe_now' => ['required', 'boolean'],
        ];
    }
}
