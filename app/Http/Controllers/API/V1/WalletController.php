<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wallet\FundWalletRequest;
use App\Http\Requests\Wallet\VerifyPaymentRequest;
use App\Http\Resources\WalletResource;
use App\Http\Resources\WalletTransactionResource;
use App\Models\WalletTransaction;
use App\Services\PaystackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WalletController extends Controller
{
    public function __construct(protected PaystackService $paystack) {}

    // ── Balance ───────────────────────────────────────────────────────────────

    public function show(): JsonResponse
    {
        $wallet = auth()->user()->wallet()->firstOrFail();
        return response()->json(['data' => new WalletResource($wallet)]);
    }

    // ── Paystack public key (safe to return to frontend) ──────────────────────

    public function paystackPublicKey(): JsonResponse
    {
        return response()->json([
            'data' => ['public_key' => config('paystack.public_key')],
        ]);
    }

    // ── Fee preview (no charge — just shows breakdown) ────────────────────────

    public function chargesPreview(Request $request): JsonResponse
    {
        $request->validate(['amount' => 'required|numeric|min:100']);
        return response()->json([
            'data' => $this->paystack->calculateFee((float) $request->amount),
        ]);
    }

    // ── Initialize payment ────────────────────────────────────────────────────
    //
    // KEY CHANGE: passes callback_url so Paystack redirects the user back
    // to /wallet?status=callback&reference=xxx after successful payment.
    // The frontend then calls POST /wallets/verify with that reference.

    public function fund(FundWalletRequest $request): JsonResponse
    {
        $user   = auth()->user();
        $wallet = $user->wallet;

        if ($wallet?->is_frozen) {
            return response()->json(['message' => 'Your wallet is frozen. Contact support.'], 403);
        }

        // Frontend URL — set APP_FRONTEND_URL in your .env
        // e.g. APP_FRONTEND_URL=https://omshubz.com
        $frontendUrl = rtrim(config('app.frontend_url', 'http://localhost:5173'), '/');
        $callbackUrl = $frontendUrl . '/wallet?status=callback';

        try {
            $init = $this->paystack->initializeTransaction(
                email:    $user->email,
                amount:   (float) $request->amount,
                metadata: [
                    'user_id' => $user->id,
                    'purpose' => 'wallet_fund',
                ],
                extras: [
                    'callback_url' => $callbackUrl,
                ],
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $breakdown = $this->paystack->calculateFee((float) $request->amount);

        return response()->json([
            'data' => [
                'authorization_url' => $init['data']['authorization_url'],
                'reference'         => $init['data']['reference'],
                'fee'               => $breakdown['fee'],
                'total_charged'     => $breakdown['total'],
                'fee_waived'        => $breakdown['waived'],
            ],
            'message' => 'Payment initialized',
        ]);
    }

    // ── Verify + credit ───────────────────────────────────────────────────────
    //
    // Called by the frontend when Paystack redirects back with ?reference=xxx
    //
    // IDEMPOTENT: if the webhook already credited the wallet (charge.success),
    // we just return the existing transaction — no double credit.

    public function verify(VerifyPaymentRequest $request): JsonResponse
    {
        // Check if webhook already processed this reference
        $existing = WalletTransaction::where('reference', $request->reference)->first();
        if ($existing) {
            $wallet = auth()->user()->wallet;
            return response()->json([
                'data' => [
                    'wallet'      => ['balance' => (float) ($wallet?->fresh()->balance ?? 0)],
                    'transaction' => new WalletTransactionResource($existing),
                ],
                'message' => 'Wallet has been credited successfully.',
            ]);
        }

        // Webhook hasn't fired yet — verify directly with Paystack API
        try {
            $verify = $this->paystack->verifyTransaction($request->reference);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }

        $txData = $verify['data'];

        if ($txData['status'] !== 'success') {
            return response()->json([
                'message' => 'Payment was not completed. Status: ' . $txData['status'],
            ], 400);
        }

        // Security: confirm this payment was initiated by the authenticated user
        $metaUserId = $txData['metadata']['user_id'] ?? null;
        if ($metaUserId !== auth()->id()) {
            Log::critical('WalletController: user_id mismatch on verify', [
                'auth_user' => auth()->id(),
                'meta_user' => $metaUserId,
                'reference' => $request->reference,
            ]);
            return response()->json(['message' => 'Payment verification failed.'], 403);
        }

        $wallet = auth()->user()->wallet;
        if (! $wallet) {
            return response()->json(['message' => 'Wallet not found.'], 404);
        }

        $amountNaira = $txData['amount'] / 100;

        $txn = $wallet->credit(
            $amountNaira,
            'Wallet funded via Paystack',
            $request->reference,
            ['source' => 'callback_verify']
        );

        return response()->json([
            'data' => [
                'wallet'      => ['balance' => (float) $wallet->fresh()->balance],
                'transaction' => new WalletTransactionResource($txn),
            ],
            'message' => 'Wallet credited with ₦' . number_format($amountNaira, 2),
        ]);
    }

    // ── Transaction history ───────────────────────────────────────────────────

    public function transactions(): JsonResponse
    {
        $wallet = auth()->user()->wallet()->firstOrFail();
        $txns   = $wallet->transactions()->latest()->paginate(20);

        return response()->json([
            'data'    => WalletTransactionResource::collection($txns),
            'message' => 'Transactions retrieved',
            'meta'    => [
                'current_page' => $txns->currentPage(),
                'per_page'     => $txns->perPage(),
                'total'        => $txns->total(),
                'last_page'    => $txns->lastPage(),
            ],
        ]);
    }
}