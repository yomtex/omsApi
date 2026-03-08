<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaystackService
{
    protected string $secretKey;
    protected string $baseUrl = 'https://api.paystack.co';

    public function __construct()
    {
        $this->secretKey = config('paystack.secret_key')
                        ?? config('services.paystack.secret_key');
    }

    protected function headers(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->secretKey,
            'Content-Type'  => 'application/json',
        ];
    }

    /**
     * Initialize a transaction.
     *
     * @param float $amount  Amount in NAIRA (converted to kobo internally)
     * @param array $extras  Extra Paystack fields — e.g. ['callback_url' => 'https://...']
     */
    public function initializeTransaction(
        string $email,
        float  $amount,
        array  $metadata = [],
        array  $extras   = []
    ): array {
        $payload = array_merge([
            'email'    => $email,
            'amount'   => (int) round($amount * 100),
            'metadata' => $metadata,
            'currency' => 'NGN',
        ], $extras);

        $response = Http::withHeaders($this->headers())
            ->timeout(30)
            ->post("{$this->baseUrl}/transaction/initialize", $payload);

        $body = $response->json();

        if (! ($body['status'] ?? false)) {
            Log::error('Paystack: initializeTransaction failed', ['response' => $body]);
            throw new \RuntimeException($body['message'] ?? 'Paystack initialization failed.');
        }

        return $body;
    }

    /**
     * Verify a transaction by reference.
     */
    public function verifyTransaction(string $reference): array
    {
        $reference = preg_replace('/[^a-zA-Z0-9\-_]/', '', $reference);

        $response = Http::withHeaders($this->headers())
            ->timeout(30)
            ->get("{$this->baseUrl}/transaction/verify/{$reference}");

        $body = $response->json();

        if (! ($body['status'] ?? false)) {
            Log::warning('Paystack: verifyTransaction failed', [
                'reference' => $reference,
                'response'  => $body,
            ]);
            throw new \RuntimeException($body['message'] ?? 'Paystack verification failed.');
        }

        return $body;
    }

    /**
     * Verify the HMAC-SHA512 signature of an incoming webhook.
     * Always call this before processing webhook data.
     */
    public function verifyWebhookSignature(string $rawBody, string $signature): bool
    {
        $expected = hash_hmac('sha512', $rawBody, $this->secretKey);
        return hash_equals($expected, $signature);
    }

    /**
     * Calculate Paystack processing fee (Nigeria schedule).
     * 1.5% + ₦100 flat, capped at ₦2,000, waived for ≤ ₦2,500.
     *
     * @return array{fee: float, total: float, waived: bool}
     */
    public function calculateFee(float $amount): array
    {
        if ($amount <= 2500) {
            return ['fee' => 0.0, 'total' => $amount, 'waived' => true];
        }
        $fee = round(min(($amount * 0.015) + 100, 2000), 2);
        return ['fee' => $fee, 'total' => round($amount + $fee, 2), 'waived' => false];
    }
}