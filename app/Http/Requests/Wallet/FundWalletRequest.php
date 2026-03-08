<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;

/**
 * FundWalletRequest — Production Grade
 */
class FundWalletRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'amount' => [
                'required',
                'numeric',
                'min:100',          // Minimum ₦100
                'max:999999',       // Maximum ₦999,999 per transaction
            ],
            'email'  => [
                'required',
                'email:rfc',
                'max:255',
                // Email must match the authenticated user's email
                function ($attribute, $value, $fail) {
                    if (strtolower($value) !== strtolower(auth()->user()?->email ?? '')) {
                        $fail('Email must match your registered account email.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.min' => 'Minimum fund amount is ₦100.',
            'amount.max' => 'Maximum fund amount per transaction is ₦999,999.',
        ];
    }
}