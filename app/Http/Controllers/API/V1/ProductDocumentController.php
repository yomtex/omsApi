<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductDocumentResource;
use App\Models\Product;
use App\Models\ProductDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductDocumentController extends Controller
{
    /**
     * GET /products/{product_id}/documents — Public.
     */
    public function index(string $product_id): JsonResponse
    {
        $docs = ProductDocument::where('product_id', $product_id)->get();

        return response()->json([
            'data' => ProductDocumentResource::collection($docs),
        ]);
    }

    /**
     * POST /product-documents — Auth, Seller, Standard plan+.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'product_id'    => 'required|uuid|exists:products,id',
            'seller_id'     => 'nullable|uuid',
            'document_name' => 'required|string|max:255',
            'document_type' => 'required|string|max:100',
            'document_url'  => 'required|url',
        ]);

        $user    = auth()->user();
        $product = Product::findOrFail($request->product_id);

        if ($product->seller_id !== $user->id) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        if (! $user->sellerPlan?->hasDocAccess()) {
            return response()->json(['message' => 'Document uploads require Standard plan or higher.'], 403);
        }

        $doc = ProductDocument::create([
            'product_id'    => $request->product_id,
            'seller_id'     => $user->id,
            'document_name' => $request->document_name,
            'document_type' => $request->document_type,
            'document_url'  => $request->document_url,
        ]);

        return response()->json([
            'data'    => new ProductDocumentResource($doc),
            'message' => 'Document uploaded',
        ], 201);
    }

    /**
     * DELETE /product-documents/{id}
     */
    public function destroy(string $id): JsonResponse
    {
        $doc  = ProductDocument::findOrFail($id);
        $user = auth()->user();

        if ($doc->seller_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        $doc->delete();

        return response()->json(['data' => null, 'message' => 'Document deleted']);
    }
}
