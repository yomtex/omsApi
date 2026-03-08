<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * RegisterRequest — Production Grade
 *
 * SECURITY:
 * ─ Strong password enforced server-side (8+ chars, mixed case, number, symbol)
 * ─ Email normalised to lowercase, max 255 chars
 * ─ Full name strips HTML / script tags
 * ─ user_type strictly enumerated — no injection of other roles
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'email'     => [
                'required',
                'string',
                'email:rfc,dns',    // RFC + DNS MX check
                'max:255',
                'unique:users,email',
            ],
            'password'  => [
                'required',
                'string',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
                    ->uncompromised(),  // checks against HaveIBeenPwned (optional — remove if no internet)
            ],
            'full_name' => [
                'required',
                'string',
                'min:2',
                'max:80',
                'regex:/^[\pL\s\'\-]+$/u',   // Unicode letters, spaces, apostrophes, hyphens only
            ],
            'user_type' => ['required', 'in:buyer,seller'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email'          => 'Please enter a valid email address.',
            'email.unique'         => 'This email address is already registered.',
            'password.min'         => 'Password must be at least 8 characters.',
            'full_name.regex'      => 'Full name may only contain letters, spaces, hyphens, and apostrophes.',
            'user_type.in'         => 'Account type must be either buyer or seller.',
        ];
    }

    /**
     * Normalise data before validation runs.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'email'     => strtolower(trim($this->input('email', ''))),
            'full_name' => strip_tags(trim($this->input('full_name', ''))),
        ]);
    }
}