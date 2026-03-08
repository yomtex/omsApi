<?php namespace App\Http\Requests\Category;
use Illuminate\Foundation\Http\FormRequest;
class StoreCategoryRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'name'          => 'required|string|max:100',
            'slug'          => 'required|string|max:100|unique:categories,slug',
            'icon'          => 'nullable|string|max:50',
            'description'   => 'nullable|string|max:1000',
            'subcategories' => 'nullable|array',
            'subcategories.*'=> 'string|max:100',
            'sort_order'    => 'nullable|integer|min:0',
            'is_active'     => 'nullable|boolean',
        ];
    }
}
