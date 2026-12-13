<?php

namespace App\Http\Requests;

use App\Support\Plans;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:200'],
            // Kept for contract parity; the plan is derived server-side from stored rows.
            'session_type' => ['nullable', Rule::in(Plans::allKeys())],
            'session_id' => ['nullable', 'uuid'],
        ];
    }
}
