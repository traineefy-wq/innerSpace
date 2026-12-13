<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SubscriptionPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by admin.can:plans.manage
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'price_rupees' => ['required', 'regex:/^\d+(\.\d{1,2})?$/', function ($attribute, $value, $fail) {
                if (is_numeric($value) && (float) $value < 1) {
                    $fail('The minimum price is ₹1.');
                }
            }],
            'features' => ['required', 'string', function ($attribute, $value, $fail) {
                $lines = $this->featureLines((string) $value);
                if (count($lines) < 1 || count($lines) > 8) {
                    $fail('Add between 1 and 8 feature lines.');
                }
                foreach ($lines as $line) {
                    if (mb_strlen($line) > 100) {
                        $fail('Each feature line can be at most 100 characters.');
                        break;
                    }
                }
            }],
            'sort_order' => ['nullable', 'integer', 'between:0,9999'],
            'is_recommended' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['price_rupees.regex' => 'Enter a price in rupees, for example 499 or 999.50.'];
    }

    /** @return list<string> */
    public function featureLines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $text) ?: []), fn ($l) => $l !== ''));
    }

    /** @return array<string, mixed> */
    public function planData(): array
    {
        $d = $this->validated();

        return [
            'name' => $d['name'],
            'price_paise' => (int) round(((float) $d['price_rupees']) * 100),
            'features' => $this->featureLines($d['features']),
            'sort_order' => isset($d['sort_order']) ? (int) $d['sort_order'] : null,
            'is_recommended' => $this->boolean('is_recommended'),
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
