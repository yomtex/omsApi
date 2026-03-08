<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;

/**
 * VerifyPaymentRequest — Production Grade
 */
class VerifyPaymentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'reference' => [
                'required',
                'string',
                'max:100',
                // Only alphanumeric, hyphens, and underscores — no injection vectors
                'regex:/^[a-zA-Z0-9\-_]+$/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'reference.regex' => 'Invalid payment reference format.',
        ];
    }
}