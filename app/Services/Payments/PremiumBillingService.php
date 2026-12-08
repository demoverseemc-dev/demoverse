<?php

namespace App\Services\Payments;

use App\Enums\BillingInterval;
use App\Enums\PaymentStatus;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Premium checkout and payment confirmation through PayMongo.
 *
 * Premium is only activated after PayMongo itself confirms a payment of the exact amount and currency for
 * the exact checkout session we created: via a signature-verified webhook, or via a server-side lookup of
 * the session when the member returns. The browser redirect alone never activates anything.
 */
class PremiumBillingService
{
    public function __construct(private PayMongoClient $payMongo, private SubscriptionService $subscriptions) {}

    /**
     * Create a pending transaction and a PayMongo checkout session for it.
     *
     * @return array{transaction: PaymentTransaction, checkout_url: string}
     */
    public function startCheckout(User $user, BillingInterval $interval): array
    {
        if (! $this->payMongo->isConfigured()) {
            throw new PaymentProviderException('Online payments are not set up yet. Please try again later.');
        }

        $transaction = new PaymentTransaction;
        $transaction->forceFill([
            'user_id' => $user->id,
            'payment_reference' => $this->newReference(),
            'provider' => 'paymongo',
            'plan' => 'premium',
            'interval' => $interval,
            'amount' => $interval->amount(),
            'currency' => (string) config('premium.currency', 'PHP'),
            'status' => PaymentStatus::Pending,
        ])->save();

        $brand = (string) config('demoverse.brand');

        try {
            $session = $this->payMongo->createCheckoutSession([
                'line_items' => [[
                    'name' => "{$brand} Premium ({$interval->label()})",
                    'description' => $interval === BillingInterval::Yearly ? '12 months of Premium' : '1 month of Premium',
                    'amount' => $transaction->amount,
                    'currency' => $transaction->currency,
                    'quantity' => 1,
                ]],
                'payment_method_types' => config('services.paymongo.payment_methods'),
                'description' => "{$brand} Premium — {$interval->label()}",
                'reference_number' => $transaction->payment_reference,
                'success_url' => route('premium.checkout.return', $transaction),
                'cancel_url' => route('premium.checkout.cancel', $transaction),
                'send_email_receipt' => true,
                'show_description' => true,
                'show_line_items' => true,
                'metadata' => [
                    'payment_reference' => $transaction->payment_reference,
                    'user_id' => (string) $user->id,
                ],
            ]);
        } catch (PaymentProviderException|ConnectionException $exception) {
            $transaction->forceFill(['status' => PaymentStatus::Failed, 'failure_reason' => Str::limit($exception->getMessage(), 250)])->save();

            throw $exception instanceof PaymentProviderException
                ? $exception
                : new PaymentProviderException('Could not reach PayMongo. Please check your connection and try again.');
        }

        $transaction->forceFill([
            'provider_checkout_id' => $session['id'],
            'provider_intent_id' => $session['payment_intent_id'],
        ])->save();

        return ['transaction' => $transaction, 'checkout_url' => $session['checkout_url']];
    }

    /**
     * Handle a verified webhook event. Returns a short description of what happened (for the event log).
     *
     * @param  array<string, mixed>  $event  The decoded webhook body
     */
    public function handleWebhook(array $event): string
    {
        $type = (string) Arr::get($event, 'data.attributes.type');
        $resource = (array) Arr::get($event, 'data.attributes.data', []);

        return match ($type) {
            'checkout_session.payment.paid' => $this->onCheckoutPaid($resource),
            'payment.paid' => $this->onPaymentPaid($resource),
            'payment.failed' => $this->onPaymentFailed($resource),
            'payment.refunded', 'payment.refund.updated' => $this->onPaymentRefunded($resource),
            default => 'ignored',
        };
    }

    /**
     * Ask PayMongo for the checkout's current state and apply it (used when the member returns from checkout
     * and on the status poll, so Premium activates even if the webhook is delayed).
     */
    public function syncFromProvider(PaymentTransaction $transaction): PaymentTransaction
    {
        if ($transaction->status !== PaymentStatus::Pending || blank($transaction->provider_checkout_id) || ! $this->payMongo->isConfigured()) {
            return $transaction;
        }

        try {
            $session = $this->payMongo->retrieveCheckoutSession($transaction->provider_checkout_id);
        } catch (PaymentProviderException|ConnectionException $exception) {
            Log::warning('PayMongo status check failed', ['reference' => $transaction->payment_reference, 'error' => $exception->getMessage()]);

            return $transaction;
        }

        if ((string) ($session['id'] ?? '') !== $transaction->provider_checkout_id) {
            return $transaction;
        }

        $this->applySession($transaction, $session);

        if ($transaction->fresh()->status === PaymentStatus::Pending && Arr::get($session, 'attributes.status') === 'expired') {
            $this->markIfPending($transaction, PaymentStatus::Expired);
        }

        return $transaction->fresh();
    }

    /**
     * The member left the checkout page. Only a still-pending transaction is marked canceled; a payment that
     * PayMongo confirms later is still honoured.
     */
    public function markCanceled(PaymentTransaction $transaction): void
    {
        $this->markIfPending($transaction, PaymentStatus::Canceled);
    }

    /**
     * Checkouts that were never paid within the configured window are marked expired.
     */
    public function expireStaleCheckouts(): int
    {
        return PaymentTransaction::query()
            ->where('status', PaymentStatus::Pending)
            ->where('created_at', '<', now()->subHours((int) config('premium.checkout_expires_hours', 24)))
            ->update(['status' => PaymentStatus::Expired, 'updated_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function onCheckoutPaid(array $session): string
    {
        $transaction = PaymentTransaction::query()->where('provider_checkout_id', (string) ($session['id'] ?? ''))->first();

        if ($transaction === null) {
            return 'unknown checkout session';
        }

        $reference = Arr::get($session, 'attributes.metadata.payment_reference') ?? Arr::get($session, 'attributes.reference_number');

        if ($reference !== null && $reference !== $transaction->payment_reference) {
            Log::warning('PayMongo checkout reference mismatch', ['session' => $session['id'] ?? null]);

            return 'reference mismatch';
        }

        return $this->applySession($transaction, $session);
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function onPaymentPaid(array $payment): string
    {
        $transaction = $this->transactionForPayment($payment);

        if ($transaction === null) {
            return 'unknown payment';
        }

        return $this->applyPayment($transaction, $payment);
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function onPaymentFailed(array $payment): string
    {
        $transaction = $this->transactionForPayment($payment);

        if ($transaction === null || $transaction->status !== PaymentStatus::Pending) {
            return 'no pending transaction';
        }

        $reason = Arr::get($payment, 'attributes.failed_message') ?: Arr::get($payment, 'attributes.failed_code') ?: 'The payment was declined.';
        $transaction->forceFill([
            'status' => PaymentStatus::Failed,
            'failure_reason' => Str::limit((string) $reason, 250),
            'payment_method' => $this->methodOf($payment) ?? $transaction->payment_method,
        ])->save();

        return 'marked failed';
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function onPaymentRefunded(array $payment): string
    {
        $transaction = $this->transactionForPayment($payment);

        if ($transaction === null || ! in_array($transaction->status, [PaymentStatus::Paid, PaymentStatus::Refunded], true)) {
            return 'no paid transaction';
        }

        // Only a full refund takes Premium back; partial refunds are recorded by PayMongo but keep the period.
        if (Arr::get($payment, 'attributes.status') !== 'refunded') {
            return 'partial refund ignored';
        }

        $this->subscriptions->refund($transaction);

        return 'refunded';
    }

    /**
     * Apply the first paid payment found on a checkout session.
     *
     * @param  array<string, mixed>  $session
     */
    private function applySession(PaymentTransaction $transaction, array $session): string
    {
        $payments = (array) Arr::get($session, 'attributes.payments', []);
        $paid = collect($payments)->first(fn ($payment) => Arr::get($payment, 'attributes.status') === 'paid');

        if ($paid === null) {
            return 'no paid payment';
        }

        if ($intent = Arr::get($session, 'attributes.payment_intent.id')) {
            $transaction->provider_intent_id ??= $intent;
        }

        return $this->applyPayment($transaction, (array) $paid, Arr::get($session, 'attributes.payment_method_used'));
    }

    /**
     * Verify amount + currency, record the payment and activate Premium (idempotent).
     *
     * @param  array<string, mixed>  $payment
     */
    private function applyPayment(PaymentTransaction $transaction, array $payment, ?string $methodUsed = null): string
    {
        $amount = (int) Arr::get($payment, 'attributes.amount', -1);
        $currency = strtoupper((string) Arr::get($payment, 'attributes.currency', ''));
        $paymentId = (string) ($payment['id'] ?? '');

        if (Arr::get($payment, 'attributes.status') !== 'paid') {
            return 'payment not paid';
        }

        if ($amount !== $transaction->amount || $currency !== $transaction->currency) {
            Log::warning('PayMongo amount mismatch', ['reference' => $transaction->payment_reference, 'amount' => $amount, 'currency' => $currency]);
            $transaction->forceFill(['failure_reason' => 'Paid amount did not match the price; Premium was not activated.'])->save();

            return 'amount mismatch';
        }

        if ($transaction->provider_payment_id !== null && $paymentId !== '' && $transaction->provider_payment_id !== $paymentId) {
            return 'different payment already recorded';
        }

        if ($paymentId !== '' && PaymentTransaction::query()->where('provider_payment_id', $paymentId)->whereKeyNot($transaction->getKey())->exists()) {
            Log::warning('PayMongo payment reused for another transaction', ['payment' => $paymentId]);

            return 'payment belongs to another transaction';
        }

        if (in_array($transaction->status, [PaymentStatus::Refunded], true)) {
            return 'already refunded';
        }

        $transaction->forceFill([
            'provider_payment_id' => $paymentId !== '' ? $paymentId : $transaction->provider_payment_id,
            'provider_intent_id' => $transaction->provider_intent_id ?? Arr::get($payment, 'attributes.payment_intent_id'),
            'payment_method' => $methodUsed ?? $this->methodOf($payment) ?? $transaction->payment_method,
            'paid_at' => $transaction->paid_at ?? now(),
        ])->save();

        return $this->subscriptions->activateFromPayment($transaction) ? 'activated' : 'already applied';
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function transactionForPayment(array $payment): ?PaymentTransaction
    {
        $paymentId = (string) ($payment['id'] ?? '');
        $intentId = (string) Arr::get($payment, 'attributes.payment_intent_id', '');

        return PaymentTransaction::query()
            ->where(function ($query) use ($paymentId, $intentId) {
                $query->when($paymentId !== '', fn ($q) => $q->orWhere('provider_payment_id', $paymentId))
                    ->when($intentId !== '', fn ($q) => $q->orWhere('provider_intent_id', $intentId));
            })
            ->when($paymentId === '' && $intentId === '', fn ($q) => $q->whereRaw('1 = 0'))
            ->first();
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function methodOf(array $payment): ?string
    {
        $type = Arr::get($payment, 'attributes.source.type') ?? Arr::get($payment, 'attributes.payment_method_used');

        return is_string($type) && $type !== '' ? Str::limit($type, 30, '') : null;
    }

    private function markIfPending(PaymentTransaction $transaction, PaymentStatus $status): void
    {
        PaymentTransaction::query()
            ->whereKey($transaction->getKey())
            ->where('status', PaymentStatus::Pending)
            ->update(['status' => $status, 'updated_at' => now()]);
    }

    private function newReference(): string
    {
        do {
            $reference = 'DV-'.now()->format('ymd').'-'.Str::upper(Str::random(8));
        } while (PaymentTransaction::query()->where('payment_reference', $reference)->exists());

        return $reference;
    }
}
