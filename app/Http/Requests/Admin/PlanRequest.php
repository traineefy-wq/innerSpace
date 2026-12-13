<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by admin.can:plans.manage
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');

        return [
            // The key is fixed once created; any key sent on update is ignored.
            'key' => $creating
                ? ['required', 'regex:/^[a-z][a-z0-9_]{2,39}$/', Rule::unique('plans', 'key')]
                : ['nullable'], // ignored on update; controller never reads it
            'name' => ['required', 'string', 'max:60'],
            'price_rupees' => ['required', 'regex:/^\d+(\.\d{1,2})?$/', function ($attribute, $value, $fail) {
                if (is_numeric($value) && (float) $value < 1) {
                    $fail('The minimum price is ₹1.');
                }
            }],
            'kind' => ['required', Rule::in(['text', 'voice'])],
            'limit' => ['required', 'integer', 'between:1,500'],
            'sort_order' => ['nullable', 'integer', 'between:0,9999'],
            'is_popular' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'key.regex' => 'The key must start with a letter and use only lowercase letters, numbers and underscores (3–40 characters).',
            'price_rupees.regex' => 'Enter a price in rupees, for example 199 or 49.50.',
        ];
    }

    /** @return array{name: string, price_paise: int, message_limit: int, voice_turn_limit: int, sort_order: ?int, is_popular: bool} */
    public function planData(): array
    {
        $d = $this->validated();

        return [
            'name' => $d['name'],
            'price_paise' => (int) round(((float) $d['price_rupees']) * 100),
            'message_limit' => $d['kind'] === 'text' ? (int) $d['limit'] : 0,
            'voice_turn_limit' => $d['kind'] === 'voice' ? (int) $d['limit'] : 0,
            'sort_order' => isset($d['sort_order']) ? (int) $d['sort_order'] : null,
            'is_popular' => $this->boolean('is_popular'),
        ];
    }
}
