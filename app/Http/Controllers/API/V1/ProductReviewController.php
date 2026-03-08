<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductReviewResource;
use App\Models\Order;
use App\Models\ProductReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    public function index(string $product_id): JsonResponse
    {
        $reviews = ProductReview::with('reviewer.profile')
            ->where('product_id', $product_id)
            ->latest()->paginate(20);

        return response()->json([
            'data'    => ProductReviewResource::collection($reviews),
            'message' => 'Reviews retrieved',
            'meta'    => [
                'current_page' => $reviews->currentPage(),
                'per_page'     => $reviews->perPage(),
                'total'        => $reviews->total(),
                'last_page'    => $reviews->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, string $product_id): JsonResponse
    {
        $request->validate([
            'order_id'    => 'required|uuid|exists:orders,id',
            'rating'      => 'required|integer|min:1|max:5',
            'review_text' => 'nullable|string|max:1000',
        ]);

        $user  = auth()->user();
        $order = Order::findOrFail($request->order_id);

        if (! $order->isCompleted() || $order->buyer_id !== $user->id) {
            return response()->json(['message' => 'You can only review products from completed orders.'], 403);
        }

        if (ProductReview::where('order_id', $request->order_id)->where('reviewer_id', $user->id)->exists()) {
            return response()->json(['message' => 'You have already reviewed this order.'], 409);
        }

        $review = ProductReview::create([
            'product_id'  => $product_id,
            'order_id'    => $request->order_id,
            'reviewer_id' => $user->id,
            'seller_id'   => $order->seller_id,
            'rating'      => $request->rating,
            'review_text' => $request->review_text,
        ]);

        return response()->json([
            'data'    => new ProductReviewResource($review->load('reviewer.profile')),
            'message' => 'Review submitted',
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $review = ProductReview::findOrFail($id);
        if ($review->reviewer_id !== auth()->id()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }
        $request->validate(['rating' => 'integer|min:1|max:5', 'review_text' => 'nullable|string|max:1000']);
        $review->update($request->only('rating', 'review_text'));
        return response()->json(['data' => new ProductReviewResource($review->fresh()), 'message' => 'Review updated']);
    }

    public function destroy(string $id): JsonResponse
    {
        $review = ProductReview::findOrFail($id);
        if ($review->reviewer_id !== auth()->id() && ! auth()->user()->isAdmin()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }
        $review->delete();
        return response()->json(['data' => null, 'message' => 'Review deleted']);
    }
}
