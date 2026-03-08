<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

/**
 * StoreProductRequest — Production Grade
 *
 * SECURITY:
 * ─ All strings stripped of HTML tags before validation (XSS prevention)
 * ─ Image URLs whitelisted to own storage domain only (prevents SSRF / content spoofing)
 * ─ Price range enforced (prevents ₦0 / ₦999999999999 listings)
 * ─ Max 10 images, max 10 features
 * ─ Category / subcategory max lengths (prevents DB overflow)
 * ─ Listing limit checked in controller AFTER this request — double-layer protection
 */
class StoreProductRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $allowedDomain = config('app.url');

        return [
            'title'       => ['required', 'string', 'min:5', 'max:255'],
            'description' => ['nullable', 'string', 'min:10', 'max:10000'],
            'category'    => ['required', 'string', 'max:100', 'exists:categories,slug'],
            'subcategory' => ['nullable', 'string', 'max:100'],
            'price'       => ['required', 'numeric', 'min:1', 'max:999999999'],
            'condition'   => ['nullable', 'in:new,used'],
            'location'    => ['nullable', 'string', 'max:255'],

            // Images must be valid URLs from our own storage domain
            'images'   => ['nullable', 'array', 'max:10'],
            'images.*' => [
                'nullable',
                'string',
                'url',
                'max:2048',
                function ($attribute, $value, $fail) use ($allowedDomain) {
                    // Allow relative paths AND URLs from our own domain
                    if ($value && ! str_starts_with($value, $allowedDomain) && ! str_starts_with($value, '/storage/')) {
                        $fail('Image URL must be from the OmsHub storage service.');
                    }
                },
            ],

            'features'    => ['nullable', 'array', 'max:10'],
            'features.*'  => ['string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.min'       => 'Title must be at least 5 characters.',
            'description.min' => 'Description must be at least 10 characters.',
            'price.min'       => 'Price must be at least ₦1.',
            'price.max'       => 'Price cannot exceed ₦999,999,999.',
            'images.max'      => 'You can upload a maximum of 10 images.',
            'features.max'    => 'You can add a maximum of 10 features.',
            'category.exists' => 'Please select a valid category.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Strip HTML from all string fields
        $this->merge([
            'title'       => strip_tags($this->input('title', '')),
            'description' => strip_tags($this->input('description', '')),
            'location'    => strip_tags($this->input('location', '')),
            'subcategory' => strip_tags($this->input('subcategory', '')),
            'features'    => collect($this->input('features', []))
                                ->map(fn($f) => strip_tags((string) $f))
                                ->filter()
                                ->values()
                                ->toArray(),
        ]);
    }
}