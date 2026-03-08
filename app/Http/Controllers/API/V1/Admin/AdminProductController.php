<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\ProductDocument;
use App\Models\ProductQna;
use App\Services\AiQnaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AdminProductController extends Controller
{
    // ── YOUR ORIGINAL index() — RESTORED ──────────────────────────────────────
    public function index(Request $request): JsonResponse
    {
        $query = Product::with('seller')
            ->when($request->filled('approval_status'), fn($q) => $q->where('approval_status', $request->approval_status))
            ->when($request->filled('status'),          fn($q) => $q->where('status', $request->status))
            ->when($request->filled('category'),        fn($q) => $q->where('category', $request->category))
            ->when($request->filled('search'),          fn($q) => $q->where('title', 'like', "%{$request->search}%"))
            ->latest();

        $products = $query->paginate($request->integer('per_page', 20));

        return response()->json([
            'data'    => $products->items(),
            'message' => 'Products retrieved',
            'meta'    => [
                'current_page' => $products->currentPage(),
                'per_page'     => $products->perPage(),
                'total'        => $products->total(),
                'last_page'    => $products->lastPage(),
            ],
        ]);
    }

    public function approve(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'approval_status'  => 'required|in:approved,rejected',
            'rejection_reason' => 'required_if:approval_status,rejected|nullable|string|max:500',
        ]);

        $product    = Product::findOrFail($id);
        $isApproved = $request->approval_status === 'approved';

        $product->update([
            'approval_status'  => $request->approval_status,
            'rejection_reason' => $request->rejection_reason,
            'approved_by'      => $isApproved ? auth()->id() : null,
            'approved_at'      => $isApproved ? now() : null,
            'status'           => $isApproved ? 'active' : $product->status,
        ]);

        Log::info("[Approval] Product {$product->id} ({$product->title}) " . ($isApproved ? 'APPROVED' : 'REJECTED'));

        // ── Auto-generate Q&A on approval ─────────────────────────────────────
        $qnaResult = ['attempted' => false];
        if ($isApproved) {
            $qnaResult = $this->generateQnaForProduct($product);
        }

        return response()->json([
            'data' => [
                'id'              => $product->id,
                'approval_status' => $product->approval_status,
                'approved_by'     => $product->approved_by,
                'approved_at'     => $product->approved_at,
                'status'          => $product->status,
                'qna_generation'  => $qnaResult,
            ],
            'message' => $isApproved ? 'Product approved' : 'Product rejected',
        ]);
    }

    /**
     * Generate Q&A for product on approval.
     * Reads documents directly from disk — never via HTTP to avoid self-request deadlock.
     */
    private function generateQnaForProduct(Product $product): array
    {
        Log::info("[QnA] ── Starting for product {$product->id} ({$product->title})");

        try {
            $seller = $product->seller;
            $plan   = $seller?->sellerPlan;

            Log::info("[QnA] Plan: " . ($plan?->plan_type ?? 'none') . " | canGenerateQna: " . ($plan?->canGenerateQna() ? 'YES' : 'NO') . " | used: " . ($plan?->qna_generations_used ?? 0) . "/" . ($plan?->maxQnaCount() ?? 0));

            if (! $plan || ! $plan->canGenerateQna()) {
                Log::warning("[QnA] SKIP — no plan or plan limit reached");
                return ['attempted' => true, 'skipped' => true, 'reason' => ! $plan ? 'no_plan' : 'plan_limit_reached'];
            }

            // ── Get content — read from disk, fallback to description ─────────
            $content       = '';
            $contentSource = 'none';

            $document = ProductDocument::where('product_id', $product->id)->latest()->first();

            if ($document) {
                Log::info("[QnA] Document found: {$document->document_url}");
                $content       = $this->readDocumentFromDisk($document->document_url);
                $contentSource = 'document';
                Log::info("[QnA] Document content length: " . strlen($content) . " chars");
            }

            // Always fall back to product description if document gave us nothing
            if (strlen($content) < 50) {
                Log::info("[QnA] Falling back to product description (document gave " . strlen($content) . " chars)");
                $content       = $this->buildProductDescription($product);
                $contentSource = 'product_description';
                Log::info("[QnA] Product description: " . strlen($content) . " chars | {$content}");
            }

            if (empty($content) || strlen($content) < 50) {
                Log::warning("[QnA] SKIP — content too short (" . strlen($content) . " chars). Add a description to the product.");
                return ['attempted' => true, 'skipped' => true, 'reason' => 'content_too_short', 'content_length' => strlen($content)];
            }

            $maxQna = $plan->maxQnaCount();
            Log::info("[QnA] Calling Groq for {$maxQna} pairs using source: {$contentSource}...");

            $pairs = app(AiQnaService::class)->generate($content, $maxQna);
            Log::info("[QnA] Groq returned " . count($pairs) . " pairs");

            $saved = 0;
            DB::transaction(function () use ($pairs, $product, $seller, $plan, &$saved) {
                foreach ($pairs as $index => $pair) {
                    if (empty($pair['question']) || empty($pair['answer'])) continue;

                    $record = ProductQna::firstOrCreate(
                        [
                            'product_id' => $product->id,
                            'question'   => $pair['question'],
                        ],
                        [
                            'seller_id'             => $seller->id,
                            'answer'                => $pair['answer'],
                            'is_ai_generated'       => true,
                            'is_verified_by_seller' => false,
                            'is_approved'           => false,
                            'sort_order'            => $index,
                        ]
                    );

                    if ($record->wasRecentlyCreated) $saved++;
                }

                // Track Q&A generation usage on seller plan
                $plan->increment('qna_generations_used');
            });

            Log::info("[QnA] ✅ Done — saved {$saved}/{$maxQna} pairs for product {$product->id}");

            return [
                'attempted'      => true,
                'skipped'        => false,
                'content_source' => $contentSource,
                'pairs_saved'    => $saved,
                'pairs_total'    => count($pairs),
            ];

        } catch (\Exception $e) {
            // Never block approval if Q&A generation fails — just log it
            Log::error("[QnA] ❌ FAILED for product " . $product->id . ': ' . $e->getMessage());
            return ['attempted' => true, 'skipped' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Read document content directly from disk using Storage facade.
     * NO HTTP requests — avoids the self-request deadlock.
     */
    private function readDocumentFromDisk(string $url): string
    {
        try {
            $parsed = parse_url($url);
            $path   = $parsed['path'] ?? '';

            if (! str_starts_with($path, '/storage/')) {
                Log::warning("[QnA] Cannot resolve storage path from URL: {$url}");
                return '';
            }

            $relativePath = substr($path, strlen('/storage/'));

            Log::info("[QnA] Reading from disk: {$relativePath}");

            if (! Storage::disk('public')->exists($relativePath)) {
                Log::warning("[QnA] File not found on disk: {$relativePath}");
                return '';
            }

            $bytes = Storage::disk('public')->get($relativePath);

            Log::info("[QnA] File read — size: " . strlen($bytes) . " bytes");

            return app(AiQnaService::class)->extractTextFromUrl($url, $bytes);

        } catch (\Exception $e) {
            Log::warning("[QnA] readDocumentFromDisk failed: " . $e->getMessage());
            return '';
        }
    }

    /**
     * Build a description string from product fields.
     * Fallback when no document is uploaded or document is unreadable.
     */
    private function buildProductDescription(Product $product): string
    {
        $parts = array_filter([
            "Product: "  . ($product->title ?? ''),
            "Category: " . ($product->category ?? ''),
            "Condition: ". ($product->condition ?? ''),
            "Price: "    . ($product->price ?? ''),
            "Location: " . ($product->location ?? ''),
            $product->description
                ? "Description: {$product->description}"
                : null,
            ! empty($product->features)
                ? "Features: " . (is_array($product->features)
                    ? implode(', ', $product->features)
                    : $product->features)
                : null,
        ]);

        return implode("\n", $parts);
    }
}