<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\ImageMetadata;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ImageMetadataController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'image_url'         => 'required|url',
            'product_id'        => 'nullable|uuid|exists:products,id',
            'has_exif'          => 'boolean',
            'exif_data'         => 'nullable|array',
            'resolution_width'  => 'nullable|integer',
            'resolution_height' => 'nullable|integer',
            'file_size_bytes'   => 'nullable|integer',
            'is_flagged'        => 'boolean',
            'flag_reason'       => 'nullable|string|max:500',
        ]);

        $meta = ImageMetadata::create([
            ...$request->validated(),
            'uploaded_by' => auth()->id(),
        ]);

        return response()->json([
            'data' => [
                'id'          => $meta->id,
                'image_url'   => $meta->image_url,
                'is_flagged'  => $meta->is_flagged,
                'flag_reason' => $meta->flag_reason,
                'created_at'  => $meta->created_at,
            ],
            'message' => 'Image metadata recorded',
        ], 201);
    }
}
