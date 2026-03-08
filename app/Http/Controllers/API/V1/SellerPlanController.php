<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SellerPlanResource;
use Illuminate\Http\JsonResponse;

class SellerPlanController extends Controller
{
    public function show(): JsonResponse
    {
        $plan = auth()->user()->sellerPlan()->firstOrFail();
        return response()->json(['data' => new SellerPlanResource($plan)]);
    }
}
