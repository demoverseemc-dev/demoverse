<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin server-side wrapper around the PayMongo REST API (https://developers.paymongo.com).
 *
 * The secret key never leaves the server. Live keys (sk_live_) are refused unless PAYMONGO_ALLOW_LIVE=true,
 * so a development machine cannot take real payments by accident.
 */
class PayMongoClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.paymongo.secret_key'));
    }

    public function isLiveKey(): bool
    {
        return str_starts_with((string) config('services.paymongo.secret_key'), 'sk_live_');
    }

    /**
     * Create a hosted checkout session.
     *
     * @param  array<string, mixed>  $attributes  PayMongo checkout_session attributes
     * @return array{id: string, checkout_url: string, payment_intent_id: ?string}
     */
    public function createCheckoutSession(array $attributes): array
    {
        $response = $this->request()->post('/checkout_sessions', ['data' => ['attributes' => $attributes]]);

        if ($response->failed()) {
            $detail = $response->json('errors.0.detail') ?? 'HTTP '.$response->status();

            throw new PaymentProviderException('PayMongo could not start the checkout: '.$detail);
        }

        $id = (string) $response->json('data.id');
        $url = (string) $response->json('data.attributes.checkout_url');

        if ($id === '' || $url === '') {
            throw new PaymentProviderException('PayMongo returned an incomplete checkout session.');
        }

        return [
            'id' => $id,
            'checkout_url' => $url,
            'payment_intent_id' => $response->json('data.attributes.payment_intent.id'),
        ];
    }

    /**
     * Fetch a checkout session (used to confirm a payment server-side when the member returns).
     *
     * @return array<string, mixed> The session resource ({id, type, attributes})
     */
    public function retrieveCheckoutSession(string $id): array
    {
        $response = $this->request()->get('/checkout_sessions/'.rawurlencode($id));

        if ($response->failed()) {
            throw new PaymentProviderException('PayMongo could not load the checkout session (HTTP '.$response->status().').');
        }

        return (array) $response->json('data');
    }

    /**
     * Verify the Paymongo-Signature header ("t=<timestamp>,te=<test sig>,li=<live sig>").
     * The signature is HMAC-SHA256 of "<timestamp>.<raw body>" with the webhook secret.
     */
    public function verifyWebhookSignature(string $payload, ?string $header, bool $livemode): bool
    {
        $secret = (string) config('services.paymongo.webhook_secret');

        if ($secret === '' || blank($header)) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $header) as $piece) {
            [$key, $value] = array_pad(explode('=', trim($piece), 2), 2, '');
            $parts[$key] = $value;
        }

        $timestamp = $parts['t'] ?? '';
        $signature = $livemode ? ($parts['li'] ?? '') : ($parts['te'] ?? '');

        if ($timestamp === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        return hash_equals($expected, $signature);
    }

    private function request(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new PaymentProviderException('Payments are not set up yet. Please try again later.');
        }

        if ($this->isLiveKey() && ! config('services.paymongo.allow_live')) {
            throw new RuntimeException('Refusing to use a live PayMongo key. Use sk_test_ keys, or set PAYMONGO_ALLOW_LIVE=true in production.');
        }

        return Http::baseUrl((string) config('services.paymongo.base_url'))
            ->withBasicAuth((string) config('services.paymongo.secret_key'), '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->retry(2, 300, fn ($exception) => $exception instanceof ConnectionException, throw: false);
    }
}
