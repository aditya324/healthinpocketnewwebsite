<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'message' => trim($this->string('message')->toString()),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:300'],
            'history' => ['sometimes', 'array', 'max:10'],
            'history.*.role' => ['required', 'string', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:4000'],
            'conversation' => ['sometimes', 'nullable', 'string', 'max:64'],
            'context' => ['sometimes', 'nullable', 'array'],
            'context.type' => ['required_with:context', 'string', 'in:service,package,category'],
            'context.slug' => ['required_with:context', 'string', 'max:120'],
        ];
    }
}
