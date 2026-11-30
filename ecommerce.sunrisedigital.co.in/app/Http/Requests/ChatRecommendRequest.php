<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChatRecommendRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $category = trim($this->string('category')->toString());

        $this->merge([
            'category' => $category === '' ? null : $category,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => ['nullable', 'string', 'max:120'],
            'billing' => ['required', 'string', Rule::in(['one-time', 'monthly'])],
            'budget' => ['required', 'string', Rule::in(['under-10', '10-25', '25-50', 'over-50'])],
            'conversation' => ['nullable', 'string', 'max:64'],
        ];
    }
}
