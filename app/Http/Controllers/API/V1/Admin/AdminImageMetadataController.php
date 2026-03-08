<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImageMetadata;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminImageMetadataController extends Controller
{
    public function index(): JsonResponse
    {
        $records = ImageMetadata::orderByDesc('is_flagged')->orderByDesc('created_at')->paginate(20);

        return response()->json([
            'data'    => $records,
            'message' => 'Image metadata retrieved',
            'meta'    => [
                'current_page' => $records->currentPage(),
                'per_page'     => $records->perPage(),
                'total'        => $records->total(),
                'last_page'    => $records->lastPage(),
            ],
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'is_flagged'  => 'boolean',
            'reviewed_by' => 'nullable|uuid',
            'reviewed_at' => 'nullable|date',
        ]);

        $meta = ImageMetadata::findOrFail($id);
        $meta->update([
            'is_flagged'  => $request->boolean('is_flagged', $meta->is_flagged),
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        return response()->json(['data' => $meta->fresh(), 'message' => 'Image metadata updated']);
    }
}
