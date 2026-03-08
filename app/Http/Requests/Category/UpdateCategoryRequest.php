<?php namespace App\Http\Requests\Category;
use Illuminate\Foundation\Http\FormRequest;
class UpdateCategoryRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'name'          => 'string|max:100',
            'slug'          => 'string|max:100|unique:categories,slug,'.$this->route('id'),
            'icon'          => 'nullable|string|max:50',
            'description'   => 'nullable|string|max:1000',
            'subcategories' => 'nullable|array',
            'sort_order'    => 'nullable|integer|min:0',
            'is_active'     => 'nullable|boolean',
        ];
    }
}
