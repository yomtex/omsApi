<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\PaystackService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * PaystackWebhookController
 *
 * Paystack POSTs to this endpoint from THEIR servers after every payment event.
 * This is the PRIMARY credit path — it fires even if the user closes the
 * browser immediately after paying (the callback URL cannot guarantee delivery).
 *
 * HOW IT WORKS:
 *   1. Paystack POSTs JSON to POST /api/v1/webhooks/paystack
 *   2. We verify HMAC-SHA512 signature using our secret key
 *   3. event = charge.success → credit the wallet
 *   4. Always respond 200 (non-200 causes Paystack to retry for 72 hours)
 *
 * ROUTE SETUP (routes/api.php):
 *   Must be OUTSIDE all middleware groups (no auth, no check.app.key)
 *   Must be excluded from CSRF in VerifyCsrfToken or bootstrap/app.php
 *
 * PAYSTACK DASHBOARD:
 *   Settings → API Keys & Webhooks → Webhook URL:
 *   https://yourdomain.com/api/v1/webhooks/paystack
 *   Tick: charge.success
 */
class PaystackWebhookController extends Controller
{
    public function __construct(protected PaystackService $paystack) {}

    public function handle(Request $request): Response
    {
        $rawBody   = $request->getContent();
        $signature = $request->header('x-paystack-signature', '');

        // 1. Reject invalid signatures — but still return 200
        if (! $this->paystack->verifyWebhookSignature($rawBody, $signature)) {
            Log::warning('Paystack webhook: invalid signature', ['ip' => $request->ip()]);
            return response('OK', 200);
        }

        $payload = json_decode($rawBody, true);
        $event   = $payload['event'] ?? 'unknown';

        Log::info("Paystack webhook received: {$event}");

        if ($event === 'charge.success') {
            $this->handleChargeSuccess($payload['data'] ?? []);
        }

        return response('OK', 200);
    }

    private function handleChargeSuccess(array $data): void
    {
        $reference  = $data['reference']           ?? null;
        $status     = $data['status']              ?? null;
        $amountKobo = $data['amount']              ?? 0;
        $userId     = $data['metadata']['user_id'] ?? null;

        if (! $reference || $status !== 'success' || ! $userId) {
            Log::warning('Paystack webhook: missing required fields', compact('reference', 'status', 'userId'));
            return;
        }

        // Idempotency — skip if already processed
        if (WalletTransaction::where('reference', $reference)->exists()) {
            Log::info('Paystack webhook: already processed', compact('reference'));
            return;
        }

        $user   = User::find($userId);
        $wallet = $user?->wallet;

        if (! $wallet) {
            Log::error('Paystack webhook: wallet not found', compact('userId', 'reference'));
            return;
        }

        if ($wallet->is_frozen) {
            Log::warning('Paystack webhook: wallet frozen, skipping', compact('userId'));
            return;
        }

        $amountNaira = $amountKobo / 100;

        $wallet->credit(
            $amountNaira,
            'Wallet funded via Paystack',
            $reference,
            [
                'source'   => 'webhook',
                'event'    => 'charge.success',
                'channel'  => $data['channel']  ?? null,
                'currency' => $data['currency'] ?? 'NGN',
                'paid_at'  => $data['paid_at']  ?? null,
            ]
        );

        Log::info('Paystack webhook: wallet credited', [
            'user_id'   => $userId,
            'amount'    => $amountNaira,
            'reference' => $reference,
        ]);
    }
}