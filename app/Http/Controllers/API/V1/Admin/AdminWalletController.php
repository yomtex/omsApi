<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminWalletController extends Controller
{
    public function freeze(Request $request, string $user_id): JsonResponse
    {
        $request->validate(['is_frozen' => 'required|boolean']);

        $wallet = Wallet::where('user_id', $user_id)->firstOrFail();
        $wallet->update(['is_frozen' => $request->is_frozen]);

        return response()->json([
            'data' => [
                'user_id'   => $user_id,
                'is_frozen' => $wallet->is_frozen,
            ],
            'message' => $wallet->is_frozen ? 'Wallet frozen' : 'Wallet unfrozen',
        ]);
    }
}
