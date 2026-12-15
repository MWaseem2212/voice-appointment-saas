<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Stripe Checkout (hosted payment page). The clinic pays on Stripe's page, so no card number ever touches this app.
 * Docs: https://docs.stripe.com/api/checkout/sessions
 */
class StripeGateway
{
    private const API = 'https://api.stripe.com/v1';

    public function enabled(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    /** @return array{id: string, url: string} */
    public function createCheckout(Payment $payment, string $title, string $successUrl, string $cancelUrl, ?string $email = null): array
    {
        $body = [
            'mode'                 => 'payment',
            'success_url'          => $successUrl,
            'cancel_url'           => $cancelUrl,
            'client_reference_id'  => (string) $payment->id,
            'metadata'             => ['payment_id' => (string) $payment->id, 'clinic_id' => (string) $payment->clinic_id],
            'line_items'           => [[
                'quantity'   => 1,
                'price_data' => [
                    'currency'     => strtolower($payment->currency),
                    'unit_amount'  => (int) round(((float) $payment->amount) * 100),
                    'product_data' => ['name' => $title],
                ],
            ]],
        ];

        if ($email) {
            $body['customer_email'] = $email;
        }

        $response = Http::withToken((string) config('services.stripe.secret'))->asForm()->timeout(20)
            ->post(self::API . '/checkout/sessions', $body);

        if (! $response->successful() || ! $response->json('id') || ! $response->json('url')) {
            throw new RuntimeException('Stripe: ' . ($response->json('error.message') ?: 'could not start the payment'));
        }

        return ['id' => $response->json('id'), 'url' => $response->json('url')];
    }

    /** Ask Stripe directly whether this Checkout Session was paid (we never trust the browser redirect alone). */
    public function isPaid(string $sessionId): bool
    {
        $response = Http::withToken((string) config('services.stripe.secret'))->timeout(20)
            ->get(self::API . '/checkout/sessions/' . urlencode($sessionId));

        return $response->successful() && $response->json('payment_status') === 'paid';
    }

    /** Check the "Stripe-Signature" header of a webhook (HMAC-SHA256 of "timestamp.payload"). */
    public function validSignature(string $payload, ?string $header, int $tolerance = 300): bool
    {
        $secret = (string) config('services.stripe.webhook_secret');

        if ($secret === '' || ! $header) {
            return false;
        }

        $time = null;
        $sigs = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $time = (int) $v;
            } elseif ($k === 'v1') {
                $sigs[] = $v;
            }
        }

        if (! $time || abs(time() - $time) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $time . '.' . $payload, $secret);

        foreach ($sigs as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }
}
