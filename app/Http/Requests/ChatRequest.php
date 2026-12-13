<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('input_type')) {
            $this->merge(['input_type' => 'text']);
        }
    }

    public function rules(): array
    {
        return [
            'session_id' => ['required', 'uuid'],
            'content' => ['required', 'string', 'min:1', 'max:4000'],
            'input_type' => ['required', Rule::in(['text', 'voice_transcript'])],
        ];
    }
}
