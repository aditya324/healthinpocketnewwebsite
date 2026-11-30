<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChatCallRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim($this->string('name')->toString()),
            'phone' => trim($this->string('phone')->toString()),
            'email' => trim($this->string('email')->toString()),
            'preferred_time' => trim($this->string('preferred_time')->toString()),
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
            'phone' => ['required', 'string', 'regex:/^[0-9+\s()-]{8,20}$/'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'preferred_time' => ['required', 'string', 'max:80'],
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
            'phone.regex' => 'Enter a phone number the team can call.',
            'preferred_time.required' => 'Tell the team when to call.',
            'consent.accepted' => 'Tick the box so the team can call you.',
        ];
    }
}
