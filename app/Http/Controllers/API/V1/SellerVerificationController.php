<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SellerVerificationResource;
use App\Models\SellerVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerVerificationController extends Controller
{
    public function show(string $user_id): JsonResponse
    {
        $verification = SellerVerification::where('user_id', $user_id)->firstOrFail();
        return response()->json(['data' => new SellerVerificationResource($verification)]);
    }

    public function update(Request $request, string $user_id): JsonResponse
    {
        $authUser = auth()->user();

        // Admins can update any; sellers update their own
        if ($authUser->id !== $user_id && ! $authUser->isAdmin()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        $request->validate([
            'phone_verified'     => 'boolean',
            'id_verified'        => 'boolean',
            'business_verified'  => 'boolean',
            'trust_score'        => 'integer|min:0|max:100',
            'verification_level' => 'string|in:basic,verified,premium',
            'badges'             => 'array',
            'badges.*'           => 'string|max:50',
        ]);

        $verification = SellerVerification::where('user_id', $user_id)->firstOrFail();
        $verification->update([
            ...$request->validated(),
            'verified_at' => $request->boolean('id_verified') ? now() : $verification->verified_at,
        ]);

        return response()->json([
            'data'    => new SellerVerificationResource($verification->fresh()),
            'message' => 'Seller verification updated',
        ]);
    }
}
