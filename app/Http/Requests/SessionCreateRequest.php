<?php

namespace App\Http\Requests;

use App\Support\Plans;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SessionCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'session_type' => ['required', Rule::in(Plans::keys())],
            'mood_checkin_id' => [
                'nullable', 'uuid',
                Rule::exists('mood_checkins', 'id')->where('user_id', $this->user()?->id),
            ],
        ];
    }
}
