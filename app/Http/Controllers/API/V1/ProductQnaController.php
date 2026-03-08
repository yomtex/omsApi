<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductQnaResource;
use App\Models\Product;
use App\Models\ProductQna;
use App\Services\AiQnaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductQnaController extends Controller
{
    public function index(string $product_id): JsonResponse
    {
        $user  = auth()->user();
        $query = ProductQna::where('product_id', $product_id)->orderBy('sort_order');

        if (! $user || (! $user->isAdmin() && Product::find($product_id)?->seller_id !== $user->id)) {
            $query->approved();
        }

        return response()->json(['data' => ProductQnaResource::collection($query->get())]);
    }

    public function store(Request $request, string $product_id): JsonResponse
    {
        $validated = $request->validate([
            'question'        => 'required|string|max:1000',
            'answer'          => 'required|string|max:5000',
            'is_ai_generated' => 'boolean',
            'sort_order'      => 'integer|min:0',
        ]);

        $user    = auth()->user();
        $product = Product::findOrFail($product_id);

        if ($product->seller_id !== $user->id) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        if (! $user->sellerPlan?->hasQnaAccess()) {
            return response()->json(['message' => 'Q&A generation requires a Standard or Premium plan.'], 403);
        }

        $qna = ProductQna::create([
            ...$validated,
            'product_id'            => $product_id,
            'seller_id'             => $user->id,
            'is_verified_by_seller' => true,
        ]);

        return response()->json([
            'data'    => new ProductQnaResource($qna),
            'message' => 'Q&A created. Pending admin approval.',
        ], 201);
    }

    /**
     * PUT /products/{product_id}/qna/{qna_id}
     *
     * FIX: Added $product_id parameter to match the route definition.
     * Previously this only accepted $id which caused a route–controller
     * parameter mismatch, resulting in 404 "Resource not found" errors.
     *
     * Also now verifies the QnA actually belongs to the given product,
     * preventing cross-product edits via URL manipulation.
     */
    public function update(Request $request, string $product_id, string $qna_id): JsonResponse
    {
        // Scope lookup to the product so a seller can't edit another product's QnA
        $qna  = ProductQna::where('product_id', $product_id)->findOrFail($qna_id);
        $user = auth()->user();

        if ($qna->seller_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        $validated = $request->validate([
            'question'              => 'sometimes|string|max:1000',
            'answer'                => 'sometimes|string|max:5000',
            'sort_order'            => 'sometimes|integer|min:0',
            'is_verified_by_seller' => 'sometimes|boolean',
        ]);

        $qna->update([
            ...$validated,
            ...( ! $request->has('is_verified_by_seller') ? ['is_verified_by_seller' => true] : []),
        ]);

        return response()->json([
            'data'    => new ProductQnaResource($qna->fresh()),
            'message' => 'Q&A updated',
        ]);
    }

    /**
     * DELETE /products/{product_id}/qna/{qna_id}
     */
    public function destroy(string $product_id, string $qna_id): JsonResponse
    {
        $qna  = ProductQna::where('product_id', $product_id)->findOrFail($qna_id);
        $user = auth()->user();

        if ($qna->seller_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        $qna->delete();

        return response()->json(['data' => null, 'message' => 'Q&A entry deleted']);
    }

    /**
     * POST /products/{product_id}/generate-qna
     */
    public function generate(Request $request, string $product_id): JsonResponse
    {
        $request->validate([
            'document_content' => 'required|string|min:50|max:10000',
            'document_name'    => 'nullable|string|max:255',
        ]);

        $user    = auth()->user();
        $product = Product::findOrFail($product_id);

        if ($product->seller_id !== $user->id) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        if (! $user->sellerPlan?->hasQnaAccess()) {
            return response()->json(['message' => 'Q&A generation requires a Standard or Premium plan.'], 403);
        }

        try {
            $maxQna = $user->sellerPlan->maxQnaCount();
            $pairs  = app(AiQnaService::class)->generate($request->document_content, $maxQna);

            $savedPairs = DB::transaction(function () use ($pairs, $product_id, $user) {
                $saved = [];

                foreach ($pairs as $index => $pair) {
                    if (empty($pair['question']) || empty($pair['answer'])) continue;

                    $qna = ProductQna::firstOrCreate(
                        [
                            'product_id' => $product_id,
                            'question'   => $pair['question'],
                        ],
                        [
                            'seller_id'             => $user->id,
                            'answer'                => $pair['answer'],
                            'is_ai_generated'       => true,
                            'is_verified_by_seller' => false,
                            'sort_order'            => $index,
                        ]
                    );

                    $saved[] = $qna;
                }

                return $saved;
            });

            return response()->json([
                'data' => [
                    'success' => true,
                    'count'   => count($savedPairs),
                    'qaPairs' => $pairs,
                ],
                'message' => 'Q&A generated successfully',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'data' => [
                    'success' => false,
                    'count'   => 0,
                    'qaPairs' => [],
                    'error'   => $e->getMessage(),
                ],
            ]);
        }
    }
}