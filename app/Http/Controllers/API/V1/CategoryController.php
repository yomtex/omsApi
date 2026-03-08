<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::active()->get();
        return response()->json(['data' => CategoryResource::collection($categories)]);
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());
        return response()->json([
            'data'    => new CategoryResource($category),
            'message' => 'Category created',
        ], 201);
    }

    public function update(UpdateCategoryRequest $request, string $id): JsonResponse
    {
        $category = Category::findOrFail($id);
        $category->update($request->validated());
        return response()->json([
            'data'    => new CategoryResource($category->fresh()),
            'message' => 'Category updated',
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $category = Category::findOrFail($id);

        // Doc says: 409 if active products exist
        if ($category->products()->where('status', 'active')->exists()) {
            return response()->json([
                'message' => 'Cannot delete category with active products. Deactivate or reassign products first.',
            ], 409);
        }

        $category->delete();
        return response()->json(['data' => null, 'message' => 'Category deleted']);
    }
}
