<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SellerReviewResource;
use App\Models\SellerReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerReviewController extends Controller
{
    public function index(string $seller_id): JsonResponse
    {
        $reviews = SellerReview::with('reviewer.profile')
            ->where('seller_id', $seller_id)
            ->latest()->paginate(20);

        return response()->json([
            'data'    => SellerReviewResource::collection($reviews),
            'message' => 'Reviews retrieved',
            'meta'    => [
                'current_page' => $reviews->currentPage(),
                'per_page'     => $reviews->perPage(),
                'total'        => $reviews->total(),
                'last_page'    => $reviews->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, string $seller_id): JsonResponse
    {
        $request->validate(['rating' => 'required|integer|min:1|max:5', 'review_text' => 'nullable|string|max:1000']);
        $user = auth()->user();

        if ($user->id === $seller_id) {
            return response()->json(['message' => 'Cannot review yourself.'], 422);
        }

        $review = SellerReview::create([
            'seller_id'   => $seller_id,
            'reviewer_id' => $user->id,
            'rating'      => $request->rating,
            'review_text' => $request->review_text,
        ]);

        return response()->json([
            'data'    => new SellerReviewResource($review->load('reviewer.profile')),
            'message' => 'Seller review submitted',
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $review = SellerReview::findOrFail($id);
        if ($review->reviewer_id !== auth()->id()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }
        $request->validate(['rating' => 'integer|min:1|max:5', 'review_text' => 'nullable|string|max:1000']);
        $review->update($request->only('rating', 'review_text'));
        return response()->json(['data' => new SellerReviewResource($review->fresh()), 'message' => 'Review updated']);
    }

    public function destroy(string $id): JsonResponse
    {
        $review = SellerReview::findOrFail($id);
        if ($review->reviewer_id !== auth()->id() && ! auth()->user()->isAdmin()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }
        $review->delete();
        return response()->json(['data' => null, 'message' => 'Review deleted']);
    }
}
