<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChatLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim($this->string('name')->toString()),
            'email' => trim($this->string('email')->toString()),
            'summary' => trim($this->string('summary')->toString()),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'summary' => ['required', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'consent.accepted' => 'Tick the box so the team can reply to you.',
        ];
    }
}
