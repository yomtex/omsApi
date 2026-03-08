<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'full_name'  => 'nullable|string|max:255',
            'avatar_url' => 'nullable|url',
            'phone'      => 'nullable|string|max:20',
            'location'   => 'nullable|string|max:255',
            'is_seller'  => 'nullable|boolean',
            'user_type'  => 'nullable|in:buyer,seller',
        ];
    }
}
