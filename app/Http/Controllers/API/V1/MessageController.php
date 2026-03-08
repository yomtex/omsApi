<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(string $id): JsonResponse
    {
        $user         = auth()->user();
        $conversation = Conversation::findOrFail($id);

        if ($conversation->buyer_id !== $user->id && $conversation->seller_id !== $user->id) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        $messages = $conversation->messages()->with('sender.profile')->oldest()->paginate(50);

        return response()->json([
            'data'    => MessageResource::collection($messages),
            'message' => 'Messages retrieved',
            'meta'    => [
                'current_page' => $messages->currentPage(),
                'per_page'     => $messages->perPage(),
                'total'        => $messages->total(),
                'last_page'    => $messages->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, string $id): JsonResponse
    {
        $request->validate(['content' => 'required|string|max:5000']);
        $user         = auth()->user();
        $conversation = Conversation::findOrFail($id);

        if ($conversation->buyer_id !== $user->id && $conversation->seller_id !== $user->id) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        $message = $conversation->messages()->create([
            'sender_id' => $user->id,
            'content'   => $request->content,
        ]);

        // Update last_message_at as per docs
        $conversation->update(['last_message_at' => now()]);

        return response()->json([
            'data'    => new MessageResource($message->load('sender.profile')),
            'message' => 'Message sent',
        ], 201);
    }
}
