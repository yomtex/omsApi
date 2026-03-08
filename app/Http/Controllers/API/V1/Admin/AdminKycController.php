<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\KycResource;
use App\Models\KycVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminKycController extends Controller
{
    /**
     * GET /admin/kyc - List all KYC records with profile info.
     */
    public function index(): JsonResponse
    {
        $records = KycVerification::with('user.profile')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $data = $records->map(function ($kyc) {
            return [
                'id'                     => $kyc->id,
                'user_id'                => $kyc->user_id,
                'id_verification_status' => $kyc->id_verification_status,
                'kyc_level'              => $kyc->kyc_level,
                'id_type'                => $kyc->id_type,
                'created_at'             => $kyc->created_at,
                'profile'                => [
                    'full_name' => $kyc->user?->profile?->full_name,
                    'email'     => $kyc->user?->email,
                ],
            ];
        });

        return response()->json([
            'data'    => $data,
            'message' => 'KYC records retrieved',
            'meta'    => [
                'current_page' => $records->currentPage(),
                'per_page'     => $records->perPage(),
                'total'        => $records->total(),
                'last_page'    => $records->lastPage(),
            ],
        ]);
    }

    /**
     * PUT /admin/kyc/{user_id} - Approve or reject KYC.
     */
    public function update(Request $request, string $user_id): JsonResponse
    {
        $request->validate([
            'id_verification_status' => 'required|in:pending,approved,rejected,expired',
            'kyc_level'              => 'nullable|integer|min:0|max:3',
            'id_rejected_reason'     => 'required_if:id_verification_status,rejected|nullable|string|max:500',
        ]);

        $kyc = KycVerification::where('user_id', $user_id)->firstOrFail();
        $kyc->update([
            'id_verification_status' => $request->id_verification_status,
            'kyc_level'              => $request->kyc_level ?? $kyc->kyc_level,
            'id_rejected_reason'     => $request->id_rejected_reason,
            'verified_by'            => auth()->id(),
            'id_verified_at'         => $request->id_verification_status === 'approved' ? now() : null,
        ]);

        return response()->json([
            'data' => [
                'user_id'                => $kyc->user_id,
                'id_verification_status' => $kyc->id_verification_status,
                'kyc_level'              => $kyc->kyc_level,
                'id_verified_at'         => $kyc->id_verified_at,
                'verified_by'            => $kyc->verified_by,
            ],
            'message' => 'KYC status updated',
        ]);
    }
}
