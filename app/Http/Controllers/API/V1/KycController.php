<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\KycResource;
use App\Models\KycVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KycController extends Controller
{
    public function show(): JsonResponse
    {
        $kyc = KycVerification::where('user_id', auth()->id())->firstOrFail();
        return response()->json(['data' => new KycResource($kyc)]);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'phone_number'      => 'nullable|string|max:30',
            'id_type'           => 'nullable|in:nin,bvn,passport,drivers_license',
            'id_number'         => 'nullable|string|max:100',
            'id_document_url'   => 'nullable|url',
            'selfie_url'        => 'nullable|url',
            'address_proof_url' => 'nullable|url',
        ]);

        $kyc = KycVerification::where('user_id', auth()->id())->firstOrFail();

        // If submitting ID for the first time, reset status to pending
        $updateData = $request->validated();
        if ($request->filled('id_number') || $request->filled('id_document_url')) {
            $updateData['id_verification_status'] = 'pending';
        }

        // Level 1: phone verified when phone_number provided
        if ($request->filled('phone_number')) {
            $updateData['phone_verified'] = true;
            if ($kyc->kyc_level < 1) {
                $updateData['kyc_level'] = 1;
            }
        }

        $kyc->update($updateData);

        return response()->json([
            'data'    => new KycResource($kyc->fresh()),
            'message' => 'KYC documents submitted for review',
        ]);
    }
}
