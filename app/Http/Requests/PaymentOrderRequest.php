<?php

namespace App\Http\Requests;

use App\Support\Plans;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'session_type' => ['required', Rule::in(Plans::allKeys())],
            'session_id' => ['nullable', 'uuid'],
        ];
    }
}
