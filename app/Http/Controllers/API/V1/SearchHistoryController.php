<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\SearchHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchHistoryController extends Controller
{
    public function index(): JsonResponse
    {
        $history = SearchHistory::where('user_id', auth()->id())
            ->latest('created_at')
            ->paginate(20);

        return response()->json([
            'data'    => $history->items(),
            'message' => 'Search history retrieved',
            'meta'    => [
                'current_page' => $history->currentPage(),
                'per_page'     => $history->perPage(),
                'total'        => $history->total(),
                'last_page'    => $history->lastPage(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'query'   => 'required|string|max:255',
            'filters' => 'nullable|array',
        ]);

        $entry = SearchHistory::create([
            'user_id' => auth()->id(),
            'query'   => $request->query,
            'filters' => $request->filters,
        ]);

        return response()->json([
            'data' => [
                'id'         => $entry->id,
                'query'      => $entry->query,
                'created_at' => $entry->created_at,
            ],
            'message' => 'Search saved',
        ], 201);
    }

    public function destroy(string $id): JsonResponse
    {
        $entry = SearchHistory::findOrFail($id);

        if ($entry->user_id !== auth()->id()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        $entry->delete();

        return response()->json(['data' => null, 'message' => 'Search entry deleted']);
    }

    /**
     * DELETE /search-history — clear all history for authenticated user.
     */
    public function clear(): JsonResponse
    {
        SearchHistory::where('user_id', auth()->id())->delete();

        return response()->json(['data' => null, 'message' => 'Search history cleared']);
    }
}
