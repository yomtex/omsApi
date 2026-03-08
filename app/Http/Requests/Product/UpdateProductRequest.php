<?php namespace App\Http\Requests\Product;
use Illuminate\Foundation\Http\FormRequest;
class UpdateProductRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'title'       => 'string|max:255',
            'description' => 'nullable|string|max:10000',
            'category'    => 'string|max:100',
            'subcategory' => 'nullable|string|max:100',
            'price'       => 'numeric|min:0',
            'condition'   => 'nullable|in:new,used',
            'location'    => 'nullable|string|max:255',
            'images'      => 'nullable|array',
            'images.*'    => 'url',
            'features'    => 'nullable|array',
            'features.*'  => 'string|max:255',
            'status'      => 'in:active,sold,inactive',
        ];
    }
}
