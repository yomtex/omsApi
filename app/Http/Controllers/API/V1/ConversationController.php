<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function index(): JsonResponse
    {
        $user = auth()->user();
        $conversations = Conversation::with('buyer.profile', 'seller.profile', 'product', 'messages')
            ->where('buyer_id', $user->id)
            ->orWhere('seller_id', $user->id)
            ->orderByDesc('last_message_at')
            ->paginate(20);

        return response()->json([
            'data'    => ConversationResource::collection($conversations),
            'message' => 'Conversations retrieved',
            'meta'    => [
                'current_page' => $conversations->currentPage(),
                'per_page'     => $conversations->perPage(),
                'total'        => $conversations->total(),
                'last_page'    => $conversations->lastPage(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'seller_id'  => 'required|uuid|exists:users,id',
            'product_id' => 'nullable|uuid|exists:products,id',
        ]);

        $user = auth()->user();

        if ($user->id === $request->seller_id) {
            return response()->json(['message' => 'Cannot start a conversation with yourself.'], 422);
        }

        $existing = Conversation::where('buyer_id', $user->id)
            ->where('seller_id', $request->seller_id)
            ->when($request->product_id, fn ($q) => $q->where('product_id', $request->product_id))
            ->first();

        if ($existing) {
            return response()->json([
                'data'    => ['id' => $existing->id],
                'message' => 'Conversation already exists',
            ]);
        }

        $conversation = Conversation::create([
            'buyer_id'   => $user->id,
            'seller_id'  => $request->seller_id,
            'product_id' => $request->product_id,
        ]);

        return response()->json([
            'data'    => ['id' => $conversation->id],
            'message' => 'Conversation created',
        ], 201);
    }
}
