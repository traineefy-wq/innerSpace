<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by admin.can:payments.refund
    }

    public function rules(): array
    {
        return [
            'amount_rupees' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount_rupees.required' => 'Enter the amount to refund.',
            'amount_rupees.regex' => 'Enter a valid amount in rupees, for example 199 or 49.50.',
            'reason.required' => 'Please give a short reason for the refund.',
        ];
    }

    /** Paise. */
    public function amountPaise(): int
    {
        return (int) round(((float) $this->validated()['amount_rupees']) * 100);
    }
}
