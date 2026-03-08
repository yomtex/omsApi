<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\ImageHash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ImageHashController extends Controller
{
    public function check(Request $request): JsonResponse
    {
        $request->validate(['hash' => 'required|string']);

        $existing = ImageHash::where('hash', $request->hash)->first();

        if ($existing) {
            return response()->json([
                'data' => ['exists' => true, 'image_url' => $existing->image_url],
            ]);
        }

        return response()->json(['data' => ['exists' => false]]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'hash'       => 'required|string',
            'image_url'  => 'required|string',
            'product_id' => 'nullable|uuid|exists:products,id',
        ]);

        $hash = ImageHash::create([
            'hash'        => $request->hash,
            'image_url'   => $request->image_url,
            'product_id'  => $request->product_id,
            'uploaded_by' => auth()->id(),
        ]);

        return response()->json([
            'data'    => $hash,
            'message' => 'Image hash recorded',
        ], 201);
    }
}
