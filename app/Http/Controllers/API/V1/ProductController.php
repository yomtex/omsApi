<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user  = auth()->user();
        $query = Product::with('seller.profile', 'seller.sellerVerification');

        // Admin sees everything (all statuses, all approval states)
        if ($user && $user->isAdmin()) {
            // no filters — admin sees all
        }
        // Seller viewing their own products — sees all their own regardless of status
        elseif ($user && $request->filled('seller_id') && $request->seller_id === $user->id) {
            $query->where('seller_id', $user->id);
        }
        // Public / other users — only approved + active
        else {
            $query->approved()->active();
        }

        if ($request->filled('category'))    $query->where('category', $request->category);
        if ($request->filled('subcategory')) $query->where('subcategory', $request->subcategory);
        if ($request->filled('condition'))   $query->where('condition', $request->condition);
        if ($request->filled('location'))    $query->where('location', 'like', '%'.$request->location.'%');
        if ($request->filled('min_price'))   $query->where('price', '>=', $request->min_price);
        if ($request->filled('max_price'))   $query->where('price', '<=', $request->max_price);
        if ($request->filled('search'))      $query->search($request->search);
        if ($request->filled('status') && $user) $query->where('status', $request->status);
        if ($request->filled('approval_status') && $user) $query->where('approval_status', $request->approval_status);

        // Allow seller_id filter for non-owner public browsing (approved only already filtered above)
        if ($request->filled('seller_id') && !($user && $request->seller_id === $user->id)) {
            $query->where('seller_id', $request->seller_id);
        }

        $perPage  = min($request->integer('per_page', 20), 100);
        $products = $query->latest()->paginate($perPage);

        return response()->json([
            'data'    => ProductResource::collection($products),
            'message' => 'Products retrieved',
            'meta'    => [
                'current_page' => $products->currentPage(),
                'per_page'     => $products->perPage(),
                'total'        => $products->total(),
                'last_page'    => $products->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $product = Product::with('seller.profile', 'seller.sellerVerification')->findOrFail($id);

        // ── Unique view tracking ──────────────────────────────────────────────
        // One view per unique visitor per 24 hours.
        // Guests  → tracked by IP address
        // Members → tracked by user ID (more reliable than IP behind proxies)
        // Refreshing the page does NOT increment the counter.
        $user       = auth()->user();
        $visitor    = $user ? 'user_' . $user->id : 'ip_' . $request->ip();
        $cacheKey   = "product_view:{$id}:{$visitor}";

        if (! cache()->has($cacheKey)) {
            $product->increment('views');
            cache()->put($cacheKey, true, now()->addHours(24));
        }

        return response()->json(['data' => new ProductResource($product)]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $user = auth()->user();

        if ($user->kycLevel() < 2) {
            return response()->json(['message' => 'KYC Level 2 required to list products.'], 403);
        }

        $plan = $user->sellerPlan;
        if (! $plan || ! $plan->canAddListing()) {
            return response()->json([
                'message' => 'You have reached your listing limit. Upgrade your plan to list more products.',
            ], 403);
        }

        $product = Product::create([
            ...$request->validated(),
            'seller_id'       => $user->id,
            'approval_status' => 'pending',
            'status'          => 'active',
        ]);

        $plan->increment('listings_used');

        return response()->json([
            'data'    => new ProductResource($product),
            'message' => 'Product created. Pending admin approval.',
        ], 201);
    }

    public function update(UpdateProductRequest $request, string $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $user    = auth()->user();

        if ($product->seller_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        $product->update($request->validated());

        if ($request->hasAny(['title', 'price', 'images', 'description'])) {
            $product->update(['approval_status' => 'pending']);
        }

        return response()->json([
            'data'    => new ProductResource($product->fresh()),
            'message' => 'Product updated successfully',
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $user    = auth()->user();

        if ($product->seller_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        $product->seller->sellerPlan?->decrement('listings_used');
        $product->delete();

        return response()->json(['data' => null, 'message' => 'Product deleted successfully']);
    }
}