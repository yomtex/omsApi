<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FavoriteResource;
use App\Models\Favorite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(): JsonResponse
    {
        $favorites = Favorite::where('user_id', auth()->id())
            ->with('product')
            ->latest('created_at')
            ->paginate(20);

        return response()->json([
            'data'    => FavoriteResource::collection($favorites),
            'message' => 'Favorites retrieved',
            'meta'    => [
                'current_page' => $favorites->currentPage(),
                'per_page'     => $favorites->perPage(),
                'total'        => $favorites->total(),
                'last_page'    => $favorites->lastPage(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate(['product_id' => 'required|string']);
        $user = auth()->user();

        if (Favorite::where('user_id', $user->id)->where('product_id', $request->product_id)->exists()) {
            return response()->json(['message' => 'Product already in favorites.'], 409);
        }

        $favorite = Favorite::create(['user_id' => $user->id, 'product_id' => $request->product_id]);

        return response()->json([
            'data'    => new FavoriteResource($favorite),
            'message' => 'Added to favorites',
        ], 201);
    }

    public function destroy(string $id): JsonResponse
    {
        $favorite = Favorite::findOrFail($id);

        if ($favorite->user_id !== auth()->id()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        $favorite->delete();

        return response()->json(['data' => null, 'message' => 'Removed from favorites']);
    }
}
