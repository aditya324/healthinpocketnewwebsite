<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChatCompareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $package = ['required', 'string', 'regex:/^(service|plan):[A-Za-z0-9-]{1,120}$/'];

        return [
            'left' => $package,
            'right' => ['required', 'string', 'different:left', 'regex:/^(service|plan):[A-Za-z0-9-]{1,120}$/'],
            'conversation' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'right.different' => 'Choose two different packages to compare.',
        ];
    }
}
