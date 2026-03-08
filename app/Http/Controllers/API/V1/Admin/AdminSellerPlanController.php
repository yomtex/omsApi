<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SellerPlanResource;
use App\Models\SellerPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSellerPlanController extends Controller
{
    public function update(Request $request, string $user_id): JsonResponse
    {
        $request->validate([
            'plan_type'         => 'required|in:basic,standard,premium,enterprise',
            'max_listings'      => 'integer|min:0',
            'can_upload_docs'   => 'boolean',
            'featured_listings' => 'integer|min:0',
            'is_active'         => 'boolean',
        ]);

        $plan = SellerPlan::where('user_id', $user_id)->firstOrFail();
        $plan->update([
            ...$request->validated(),
            'activated_by' => auth()->id(),
            'activated_at' => now(),
        ]);

        return response()->json([
            'data' => [
                'id'          => $plan->id,
                'user_id'     => $plan->user_id,
                'plan_type'   => $plan->plan_type,
                'max_listings'=> $plan->max_listings,
                'updated_at'  => $plan->updated_at,
            ],
            'message' => 'Seller plan updated',
        ]);
    }
}
