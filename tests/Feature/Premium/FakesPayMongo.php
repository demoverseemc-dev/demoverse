<?php

namespace Tests\Feature\Premium;

use App\Models\PaymentTransaction;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * Simulated PayMongo for tests: test-mode keys, checkout-session payloads and signed webhook deliveries.
 * Nothing here talks to PayMongo; HTTP calls are faked with Http::fake() in each test.
 */
trait FakesPayMongo
{
    protected const WEBHOOK_SECRET = 'whsk_test_secret_for_tests';

    protected function configurePayMongo(): void
    {
        config([
            'services.paymongo.secret_key' => 'sk_test_fake_key',
            'services.paymongo.public_key' => 'pk_test_fake_key',
            'services.paymongo.webhook_secret' => self::WEBHOOK_SECRET,
            'services.paymongo.base_url' => 'https://api.paymongo.test/v1',
            'services.paymongo.payment_methods' => ['gcash', 'paymaya', 'card'],
            'services.paymongo.allow_live' => false,
        ]);
    }

    /**
     * A payment resource as PayMongo returns it.
     *
     * @return array<string, mixed>
     */
    protected function payment(PaymentTransaction $transaction, string $status = 'paid', ?int $amount = null, string $method = 'gcash', ?string $id = null): array
    {
        return [
            'id' => $id ?? 'pay_'.Str::lower(Str::random(20)),
            'type' => 'payment',
            'attributes' => [
                'amount' => $amount ?? $transaction->amount,
                'currency' => 'PHP',
                'status' => $status,
                'source' => ['type' => $method],
                'payment_intent_id' => $transaction->provider_intent_id,
                'failed_message' => $status === 'failed' ? 'Insufficient balance.' : null,
            ],
        ];
    }

    /**
     * A checkout_session resource.
     *
     * @param  array<int, array<string, mixed>>  $payments
     * @return array<string, mixed>
     */
    protected function checkoutSession(PaymentTransaction $transaction, array $payments = [], string $status = 'active'): array
    {
        return [
            'id' => $transaction->provider_checkout_id,
            'type' => 'checkout_session',
            'attributes' => [
                'checkout_url' => 'https://checkout.paymongo.test/'.$transaction->provider_checkout_id,
                'status' => $status,
                'reference_number' => $transaction->payment_reference,
                'metadata' => ['payment_reference' => $transaction->payment_reference],
                'payment_intent' => ['id' => $transaction->provider_intent_id],
                'payment_method_used' => $payments === [] ? null : ($payments[0]['attributes']['source']['type'] ?? null),
                'payments' => $payments,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $resource
     * @return array<string, mixed>
     */
    protected function event(string $type, array $resource, bool $livemode = false, ?string $id = null): array
    {
        return [
            'data' => [
                'id' => $id ?? 'evt_'.Str::lower(Str::random(20)),
                'type' => 'event',
                'attributes' => [
                    'type' => $type,
                    'livemode' => $livemode,
                    'data' => $resource,
                ],
            ],
        ];
    }

    /**
     * Deliver a webhook exactly as PayMongo would: raw JSON body + Paymongo-Signature header.
     *
     * @param  array<string, mixed>  $event
     */
    protected function deliver(array $event, ?string $secret = null): TestResponse
    {
        $body = json_encode($event, JSON_THROW_ON_ERROR);
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, $secret ?? self::WEBHOOK_SECRET);
        $livemode = (bool) ($event['data']['attributes']['livemode'] ?? false);
        $header = 't='.$timestamp.','.($livemode ? 'te=,li='.$signature : 'te='.$signature.',li=');

        return $this->call('POST', route('webhooks.paymongo'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => $header,
        ], $body);
    }
}
