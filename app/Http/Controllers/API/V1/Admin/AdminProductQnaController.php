<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductQnaResource;
use App\Models\ProductQna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminProductQnaController extends Controller
{
    /**
     * PUT /admin/product-qna/{id}
     * Generic update — e.g. edit question/answer text.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'question'    => 'sometimes|string|max:1000',
            'answer'      => 'sometimes|string|max:5000',
            'is_approved' => 'sometimes|boolean',
            'sort_order'  => 'sometimes|integer|min:0',
        ]);

        $qna = ProductQna::findOrFail($id);

        // If is_approved is being set, track who approved/rejected
        if (isset($validated['is_approved'])) {
            $validated['approved_by'] = $validated['is_approved'] ? auth()->id() : null;
        }

        $qna->update($validated);

        return response()->json([
            'data'    => new ProductQnaResource($qna->fresh()),
            'message' => 'Q&A updated',
        ]);
    }

    /**
     * PUT /admin/product-qna/{id}/approve
     * Dedicated approve/reject endpoint — called from AdminDashboard.
     * Accepts { is_approved: true|false }
     */
    public function approve(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'is_approved' => 'required|boolean',
        ]);

        $qna = ProductQna::findOrFail($id);

        $qna->update([
            'is_approved' => $validated['is_approved'],
            'approved_by' => $validated['is_approved'] ? auth()->id() : null,
        ]);

        return response()->json([
            'data'    => new ProductQnaResource($qna->fresh()),
            'message' => $validated['is_approved'] ? 'Q&A approved and published' : 'Q&A rejected',
        ]);
    }
}