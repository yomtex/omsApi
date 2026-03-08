<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminProfileController extends Controller
{
    public function suspend(Request $request, string $user_id): JsonResponse
    {
        $request->validate([
            'is_suspended'     => 'required|boolean',
            'suspended_reason' => 'nullable|string|max:500',
        ]);

        $profile = Profile::where('user_id', $user_id)->firstOrFail();
        $profile->update([
            'is_suspended'     => $request->is_suspended,
            'suspended_reason' => $request->suspended_reason,
            'suspended_at'     => $request->is_suspended ? now() : null,
        ]);

        return response()->json([
            'data' => [
                'id'               => $profile->id,
                'user_id'          => $profile->user_id,
                'is_suspended'     => $profile->is_suspended,
                'suspended_reason' => $profile->suspended_reason,
                'suspended_at'     => $profile->suspended_at,
            ],
            'message' => 'User suspended successfully',
        ]);
    }

    public function block(Request $request, string $user_id): JsonResponse
    {
        $request->validate(['is_blocked' => 'required|boolean']);

        $profile = Profile::where('user_id', $user_id)->firstOrFail();
        $profile->update([
            'is_blocked' => $request->is_blocked,
            'blocked_at' => $request->is_blocked ? now() : null,
        ]);

        // Per docs: blocking a user also freezes their wallet
        if ($request->is_blocked) {
            $profile->user->wallet?->update(['is_frozen' => true]);
        }

        return response()->json([
            'data' => [
                'id'         => $profile->id,
                'user_id'    => $profile->user_id,
                'is_blocked' => $profile->is_blocked,
                'blocked_at' => $profile->blocked_at,
            ],
            'message' => 'User blocked and wallet frozen',
        ]);
    }
}
