<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConsentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $types = config('innerspace.consent_types');

        return [
            'consent_type' => ['nullable', 'string', Rule::in($types)],
            'consent_types' => ['nullable', 'array'],
            'consent_types.*' => ['string', Rule::in($types)],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($this->resolvedTypes() === []) {
                $validator->errors()->add('consent_types', 'At least one consent type is required.');
            }
        }];
    }

    /** @return list<string> unique consent types from either field */
    public function resolvedTypes(): array
    {
        $types = (array) $this->input('consent_types', []);
        if ($this->filled('consent_type')) {
            $types[] = $this->input('consent_type');
        }

        return array_values(array_unique(array_filter($types, 'is_string')));
    }
}
